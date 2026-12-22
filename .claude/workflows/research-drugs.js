export const meta = {
  name: 'research-drugs',
  description: 'Research and validate a list of Drugs (5 at a time) into ai_research/out/validated, resuming where a stopped run left off',
  whenToUse: 'Run with args = path of a Drug list file (e.g. "ai_research/drugs/review.txt"), from the demo folder. Then import with tools/ai/import_drugs.py (dry run first).',
  phases: [
    { title: 'Plan', detail: 'batch_plan.py: next step per Drug from the files already written' },
    { title: 'Research', detail: 'drug-researcher agent, then check_research.py gate (one fix attempt)' },
    { title: 'Validate', detail: 'list_claims.py, drug-validator agent, one retry pass over unreadable sources' },
    { title: 'Apply', detail: 'apply_validation.py, then check_research.py on the validated file' },
    { title: 'Cost', detail: 'research_cost.py: the Research cost of each Drug, added to ai_research/cost/research_cost.csv' },
  ],
}

// ---------------------------------------------------------------------------------------------
// Each Drug goes research -> gate -> validate -> retry pass -> apply. Five workers take Drugs
// from one shared queue, so at most 5 Drugs are in flight and a slow Drug holds up nobody else.
// Every step writes its file, and the plan starts each Drug at the first step whose file is
// missing, so re-running finishes only what is left; a validated file that fails its check is
// moved aside (.rejected) so it is never taken as done. Deterministic steps (checks, claim
// lists, applying verdicts) are Python scripts run by a command-runner agent; only research and
// validation are judged by models, by the two agent types in .claude/agents/ (neither has a shell).
// ---------------------------------------------------------------------------------------------

const DEMO = 'C:/Users/shami/OneDrive/Desktop/PROJECTS/ayushman project/demo'
const PY = '.venv/Scripts/python'   // forward slashes: the same command works in PowerShell and Git Bash
const WORKERS = 5
const LIST = typeof args === 'string' ? args : (args && args.list) || 'ai_research/drugs/review.txt'

const RUN_SCHEMA = {
  type: 'object',
  properties: {
    ok: { type: 'boolean', description: 'true when every command exited 0' },
    output: { type: 'string', description: 'the combined output of the commands, verbatim (trim to the last 4000 characters if longer)' },
  },
  required: ['ok', 'output'],
}

const PATHS_SCHEMA = {
  type: 'object',
  properties: {
    research: { type: 'string' }, claims: { type: 'string' }, verdicts: { type: 'string' }, validated: { type: 'string' },
    claims_retry: { type: 'string' }, verdicts_retry: { type: 'string' },
    claims_recheck: { type: 'string' }, verdicts_recheck: { type: 'string' },
    admin_claims: { type: 'string' }, admin_verdicts: { type: 'string' }, admin_actions: { type: 'string' },
  },
  required: ['research', 'claims', 'verdicts', 'validated', 'claims_retry', 'verdicts_retry', 'claims_recheck',
             'verdicts_recheck', 'admin_claims', 'admin_verdicts', 'admin_actions'],
}

const PLAN_SCHEMA = {
  type: 'object',
  properties: {
    drugs: {
      type: 'array',
      items: {
        type: 'object',
        properties: {
          task: { type: 'string' }, slug: { type: 'string' }, next: { type: 'string', enum: ['done', 'apply', 'validate', 'research'] },
          retry_done: { type: 'boolean' }, report: { type: ['object', 'null'] }, existing: { type: ['object', 'null'] },
          reference: { type: ['string', 'null'] }, recheck_done: { type: 'boolean' }, admin_done: { type: 'boolean' },
          paths: PATHS_SCHEMA,
        },
        required: ['task', 'slug', 'next', 'retry_done', 'report', 'existing', 'reference', 'recheck_done', 'admin_done', 'paths'],
      },
    },
  },
  required: ['drugs'],
}

const q = (path) => `"${path}"`

/** Run commands in the demo folder; nothing else. */
function run(commands, label, phase) {
  return agent(
    `You run commands for a data pipeline and report what they printed. Do not edit, create or delete any file yourself and do not fix anything.\n` +
      `Working folder: ${DEMO}\n` +
      `Run these commands in order, from that folder, each one even if an earlier one failed:\n` +
      commands.map((c) => `  ${c}`).join('\n') +
      `\nReturn ok = true only if every command exited with code 0, and output = everything they printed.`,
    { label, phase, schema: RUN_SCHEMA, effort: 'low' },
  )
}

const afiPath = (d) => `ai_research/out/afi/${d.slug}.json`
const floraPath = (d) => `ai_research/out/flora/${d.slug}.json`

function researchTask(d) {
  const lines = [`Working directory: ${DEMO}`, `Drug: ${d.task}`, `Output path: ${d.paths.research}`]
  lines.push(`AFI formulations containing this Drug (decision record 0002, E15.6; brief, "The AFI"): ${afiPath(d)}`)
  lines.push(`Flora pages that name this Drug, for the description and the part used (decision record 0002, E15.1; brief, "The floras"): ${floraPath(d)}`)
  if (d.existing) {
    const keys = d.existing.admin_keys || {}
    const names = d.existing.admin_names || {}
    lines.push(
      `This Drug already exists in the demo (Drug ${d.existing.id}, "${d.existing.drug_name}"). Follow rule 2 of the brief (decision record 0002, E1-E2):`,
      `research these empty sections in full: ${d.existing.empty_sections.join(', ') || '(none)'};`,
      `and in these filled fixed-heading sections ONLY rows at these empty headings (index_sort, or index for pharmacovigilance; numbers as in the brief): ` +
        (Object.entries(d.existing.empty_headings || {}).map(([k, v]) => `${k}: ${v.join(', ')}`).join('; ') || '(none)') + '.',
      `You MAY also add rows to the admin's list sections and name languages (names, natural_content, medical_uses, dosage_forms, food_forms, important_formulations, lab_values, legal_status), ` +
        `leaving out what the admins already have. Their rows' keys: ` +
        (Object.entries(keys).map(([k, v]) => `${k}: ${v.join('; ')}`).join(' | ') || '(none)') +
        `. Their names (Latin half, by language): ` + (Object.entries(names).map(([k, v]) => `${k}: ${v.join('; ')}`).join(' | ') || '(none)') + '.',
      `The admins entered ${d.existing.admin_phyto_count || 0} Major Phyto Chemical(s): write at most ${10 - (d.existing.admin_phyto_count || 0)} (E4).`,
      `Leave every other filled section as [], and drug.family, synonyms, origin, strength and drug.sources blank.`,
    )
  } else {
    lines.push('This is a NEW Drug (the demo does not have it): research every section.')
  }
  if (d.reference) {
    lines.push(
      `Reference page (decision record 0002, E8): ${d.reference}. Read it page by page as images. Its items are LEADS to search for, never a source: ` +
        `list every one in "leads", each ending as a row (with its path) or a searched note. Copy nothing from it.`,
    )
  }
  lines.push('Read ai_research/briefs/research.md first and follow it exactly. Reply with one short line: the output path and how many rows you wrote per section.')
  return lines.join('\n')
}

/** check_research gate on the research file; one fix attempt by the researcher. */
async function gate(d, allowFix) {
  const check = `${PY} tools/ai/check_research.py ${q(d.paths.research)}`
  let result = await run([check], `gate ${d.slug}`, 'Research')
  if (result && !result.ok && allowFix) {
    await agent(
      `Working directory: ${DEMO}\nYour research file ${d.paths.research} failed the pipeline's checker:\n\n${result.output}\n\n` +
        `Fix exactly these problems in that file, following ai_research/briefs/research.md: remove a claim you cannot cite from an allowlisted source, ` +
        `turn a legal status row that states an absence ("Not listed", "Not evaluated", "Not retrieved") into a searched line, and cite an IUCN category from GBIF and an FDA GRAS, EMA/HMPC, FSSAI or Drugs and Cosmetics Rules row from its official readable source or remove it, and keep a CITES row only when a readable source states the listing (E12); ` +
        `empty a section the demo already has, write a name as "<Latin> - <native script>" from its name source or drop it, ` +
        `reword a banned or vague word (ai_research/wording.json), split a cell holding several names into one row each, cut natural content or formulations to the limits (most important kept, formulations in system order), ` +
        `and for an empty research target (a section, or an empty heading "<section>.<index>") add a searched line saying what you searched and why nothing qualified. ` +
        `Decision record 0002: give each human study of clinical pharmacology a Pharmacological medical use citing it; add a parts_used row (with its source) for each part your rows name; ` +
        `cite a classical source first on a Classical medical use, or move the use to a note; keep isolated-compound data only in natural_content and experimental_pharmacology; ` +
        `move a food product from dosage_forms to food_forms; account for every lead of the reference page in "leads". ` +
        `Decision record 0002, E14: give the description a note or a searched line ("description.<element>") for each of habit, stem, leaves, flowers, fruit, seed, distribution and part used; ` +
        `write the Natural contents general note and the Medical uses general note when those tables have rows; move an AYUSH term (wording.json ayush_terms) out of a Medical uses or Dosage forms cell into that row's note; ` +
        `set a dosage form company to "Generic", "OTC", "POM" or empty and a food form company to "Generic" or empty, with the generic product name in its own column (decision record 0003); remove an invented category and any "Not retrieved", "Left empty" or "Left blank" text (a searched line instead); ` +
        `give each formulation a classification (Main or Minor only with the classification_source that states it, else Unclassified) and a relationship ("Named after the Drug" or "Contains it as an ingredient"), the systems in the order Ayurveda, Siddha, Unani, Homeopathy, Sowa-Rigpa and in each the Main ones first, then the larger quantity first, and no "Minor ingredient" note (decision record 0002, E15.6; decision record 0003, Important formulations); ` +
        `note a lab value without a pharmacopoeia source "Measured in one sample, <study>", never as a limit, after the pharmacopoeia limits of the same type; write full names, not abbreviations, in table cells (only those in wording.json abbreviations_allowed may stay, E15.3). ` +
        `Decision record 0002, E15: cite a flora (with its printed page) only for the description and the part used (E15.1); write a Severity or Advice only as its source states it (the stricter value for wording such as "avoid or monitor"; a drug or food interaction's Severity is Avoid, Caution or Monitor, decision record 0003), and leave the cell empty when the source gives none, never "Not stated", which only the validation writes (E15.2); ` +
        `keep a drug or food interaction row only when its source states the interaction with that drug, class or food, and move an animal or laboratory finding that names none to experimental_pharmacology (the activity as heading; model, preparation and dose in their own columns, the result in the note; decision record 0003), never to pharmacodynamics 13, which is no longer researched (E15.4; decision record 0003, pharmacodynamics P2); ` +
        `give a row whose source covers another part, material type, preparation or regulatory scope a note saying what the source covers, and no cell naming this Drug's part for it (E15.5). ` +
        `Never add a claim to make an error go away. ` +
        `Write the whole file back and reply with one line.`,
      { label: `fix ${d.slug}`, phase: 'Research', agentType: 'drug-researcher' },
    )
    result = await run([check], `gate ${d.slug} (after fix)`, 'Research')
  }
  return result
}

function validatorTask(claims, verdicts, secondPass) {
  return (
    `Working directory: ${DEMO}\nRead ai_research/briefs/validator.md first and follow it exactly.` +
    (secondPass ? ' This is a second pass over sources a first pass could not read or did not judge; open them one at a time.' : '') +
    `\nClaims file: ${claims}\nOutput path (verdicts): ${verdicts}\n` +
    `Give a verdict for every source of every claim in that file. Reply with one short line: the output path and the counts of supported, unsupported and unreachable.`
  )
}

async function runDrug(d) {
  const base = { drug: d.task, slug: d.slug, started_at: d.next }
  const stop = (status, detail) => ({ ...base, status: 'stopped: ' + status, detail: detail || '' })
  if (d.next === 'done' && d.recheck_done && d.admin_done) {
    const r = d.report
    return { ...base, status: 'already validated', detail: r ? `${r.claims} claims, ${r.kept} kept, ${r.blanked} blanked` : '' }
  }

  if (d.next === 'research') {
    // decision record 0002, E13 and E15.6: the AFI formulations containing this Drug; E15.1: the flora pages that name
    // it. Both for the researcher, which cannot run scripts.
    const lookups = await run([`${PY} tools/ai/afi_formulations.py ${q(d.task)} --out ${q(afiPath(d))}`,
      `${PY} tools/ai/flora_pages.py ${q(d.task)} --out ${q(floraPath(d))}`], `library lookups ${d.slug}`, 'Research')
    if (!lookups || !lookups.ok) return stop('could not list the AFI formulations or the flora pages', lookups ? lookups.output : '')
    const done = await agent(researchTask(d), { label: `research ${d.slug}`, phase: 'Research', agentType: 'drug-researcher' })
    if (done === null) return stop('research agent returned nothing')
  }
  if (d.next === 'research' || d.next === 'validate') {
    // a resumed Drug gets the gate too: its research file may be one that failed last time
    const g = await gate(d, d.next === 'research')
    if (!g || !g.ok) return stop('research file fails the checker', g ? g.output : 'checker did not run')
    const claims = await run([`${PY} tools/ai/list_claims.py ${q(d.paths.research)} --out ${q(d.paths.claims)}`], `claims ${d.slug}`, 'Validate')
    if (!claims || !claims.ok) return stop('could not list claims', claims ? claims.output : '')
    const v = await agent(validatorTask(d.paths.claims, d.paths.verdicts, false), { label: `validate ${d.slug}`, phase: 'Validate', agentType: 'drug-validator' })
    if (v === null) return stop('validator returned nothing (verdicts may be missing)')
  }

  // one retry pass over sources the validator could not read (captcha, rate limit) or did not judge
  let withRetry = d.retry_done && (d.next === 'apply' || d.next === 'done')
  if (!withRetry && d.next !== 'done') {
    const listed = await run(
      [`${PY} tools/ai/list_claims.py ${q(d.paths.research)} --retry ${q(d.paths.verdicts)} --out ${q(d.paths.claims_retry)}`],
      `retry list ${d.slug}`,
      'Validate',
    )
    const m = listed && listed.ok ? listed.output.match(/Wrote (\d+) claims/) : null
    if (!m) return stop('could not list the sources to judge again', listed ? listed.output : '')
    if (Number(m[1]) > 0) {
      log(`${d.slug}: ${m[1]} claims to judge again`)
      const v = await agent(validatorTask(d.paths.claims_retry, d.paths.verdicts_retry, true), { label: `revalidate ${d.slug}`, phase: 'Validate', agentType: 'drug-validator' })
      if (v === null) return stop('second validator pass returned nothing')
      withRetry = true
    }
  }

  let verdictFiles = q(d.paths.verdicts) + (withRetry ? ' ' + q(d.paths.verdicts_retry) : '')

  // decision record 0002, E5: a second look at notes of several sentences that were rejected whole
  let summary = ''
  let warning = ''
  if (!(d.next === 'done' && d.recheck_done)) {
    const listed = await run(
      [`${PY} tools/ai/list_claims.py ${q(d.paths.research)} --recheck ${verdictFiles} --out ${q(d.paths.claims_recheck)}`],
      `recheck list ${d.slug}`,
      'Validate',
    )
    const m = listed && listed.ok ? listed.output.match(/Wrote (\d+) claims/) : null
    if (!m) return stop('could not list the notes for a second look', listed ? listed.output : '')
    if (Number(m[1]) > 0) {
      log(`${d.slug}: ${m[1]} notes for a second look`)
      const task = validatorTask(d.paths.claims_recheck, d.paths.verdicts_recheck, false) +
        '\nThis is a SECOND LOOK (validator brief: "Second look"): judge each note sentence by sentence.'
      const v = await agent(task, { label: `second look ${d.slug}`, phase: 'Validate', agentType: 'drug-validator' })
      if (v === null) return stop('second-look validator returned nothing')
      verdictFiles += ' ' + q(d.paths.verdicts_recheck)
    }
    const applied = await run(
      [
        `${PY} tools/ai/apply_validation.py ${q(d.paths.research)} ${verdictFiles}`,
        `${PY} tools/ai/check_research.py ${q(d.paths.validated)} --validated --reject`,
      ],
      `apply ${d.slug}`,
      'Apply',
    )
    if (!applied || !applied.ok) return stop('applying verdicts or checking the validated file failed (file moved aside)', applied ? applied.output : '')
    summary = (applied.output.match(/^\S+\.json: (\d+ claims.*)$/m) || ['', ''])[1]
    warning = (applied.output.match(/^WARNING:.*$/m) || [''])[0]
  }

  // decision record 0002, E11: the Admin check of an existing Drug's admin rows
  let admin = ''
  if (!d.admin_done) {
    const listed = await run([`${PY} tools/ai/admin_check.py claims ${d.slug} --out ${q(d.paths.admin_claims)}`], `admin claims ${d.slug}`, 'Apply')
    const count = listed && listed.ok ? listed.output.match(/Wrote (\d+) admin claims/) : null
    if (count && Number(count[1]) === 0) {
      await run([`${PY} tools/ai/admin_check.py apply ${q(d.paths.admin_claims)} --out ${q(d.paths.admin_actions)}`], `admin apply ${d.slug}`, 'Apply')
      admin = 'Admin check: no admin rows to check'
    } else if (count) {
      const v = await agent(
        `Working directory: ${DEMO}\nThis is an ADMIN CHECK task, not research: read ai_research/briefs/admin_check.md and follow it ` +
          `(it tells you to read ai_research/briefs/validator.md too).\nClaims file: ${d.paths.admin_claims}\nOutput path (verdicts): ${d.paths.admin_verdicts}\n` +
          `Write only that file. Reply with one short line: the output path and the counts per verdict.`,
        { label: `admin check ${d.slug}`, phase: 'Apply', agentType: 'drug-researcher' },
      )
      if (v === null) return stop('Admin check agent returned nothing')
      const acted = await run(
        [`${PY} tools/ai/admin_check.py apply ${q(d.paths.admin_claims)} ${q(d.paths.admin_verdicts)} --out ${q(d.paths.admin_actions)}`],
        `admin apply ${d.slug}`,
        'Apply',
      )
      if (!acted || !acted.ok) return stop('could not turn the Admin check into actions', acted ? acted.output : '')
      admin = (acted.output.match(/Admin check of Drug.*$/m) || [''])[0]
    } else if (!listed || !listed.ok) {
      return stop('could not list the admin claims', listed ? listed.output : '')
    }
  }
  return { ...base, status: 'validated', detail: [summary, warning, admin].filter(Boolean).join(' | ') }
}

// ---------------------------------------------------------------------------------------------
phase('Plan')
const plan = await agent(
  `Working folder: ${DEMO}\nRun this command from that folder and return its JSON output exactly as printed (do not edit any file):\n` +
    `  ${PY} tools/ai/batch_plan.py ${q(LIST)}`,
  { label: 'plan', phase: 'Plan', schema: PLAN_SCHEMA, effort: 'low' },
)
if (!plan) {
  return { error: 'could not plan the batch (is the list file readable and every line "Common | Scientific"?)' }
}
log(`${plan.drugs.length} Drugs: ` + plan.drugs.map((d) => `${d.slug} (${d.next})`).join(', '))

const results = new Array(plan.drugs.length)
let nextIndex = 0
await parallel(
  Array.from({ length: Math.min(WORKERS, plan.drugs.length) }, () => async () => {
    while (nextIndex < plan.drugs.length) {
      const i = nextIndex++
      const d = plan.drugs[i]
      results[i] = await runDrug(d).catch((e) => ({ drug: d.task, slug: d.slug, status: 'stopped: ' + String(e), detail: '' }))
      log(`${d.slug}: ${results[i].status}${results[i].detail ? ' - ' + results[i].detail.split('\n')[0] : ''}`)
    }
  }),
)
const missing = plan.drugs.filter((d, i) => !results[i]).map((d) => d.slug)
if (missing.length) {
  log(`no result for: ${missing.join(', ')} (re-run the workflow to finish them)`)
}

// Research cost (.scratch/cost-tracking/spec.md): the Steps of this run and any earlier run not yet recorded,
// added to ai_research/cost/research_cost.csv. Its label "cost" is not "<step> <slug>", so it is no Drug's
// Step. A failure here is reported and fails no Drug; the next run (or running the command) records it.
phase('Cost')
const costRun = await run([`${PY} tools/ai/research_cost.py`], 'cost', 'Cost')
const costLines = costRun
  ? costRun.output.split('\n').filter((l) => /^(Read \d+ Research run|Added \d+ lines|research_cost: )/.test(l.trim())).join('\n')
  : ''
if (costRun && costRun.ok) {
  log(`cost: ${costLines}`)
} else {
  log(`cost: not recorded - ${costLines || (costRun ? costRun.output.slice(-500) : 'the command did not run')}`)
}
return { list: LIST, results: results.filter(Boolean), missing, cost: costLines }
