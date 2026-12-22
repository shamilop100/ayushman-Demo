export const meta = {
  name: 'rerun-section',
  description: 'Research one section of one Drug again with the current rules, validate it, merge it into the validated file and dry-run its import',
  whenToUse: 'Run with args = "<drug slug> <section>" (e.g. "glycyrrhiza-glabra medical_uses"), optionally a third word: the code folder (a worktree; default the demo folder), and --keep to reuse the research file already written (skip the researcher; continue at the checker). Then import with tools/ai/import_drugs.py --replace-section (README, "Section rerun").',
  phases: [
    { title: 'Plan', detail: 'section_rerun.py plan: the task, the Drug id, the files, the AI rows the import will replace, the section pack' },
    { title: 'Research', detail: 'drug-researcher agent (Sonnet) on the one section, then check_research.py --section (one fix attempt)' },
    { title: 'Validate', detail: 'list_claims.py --section, drug-validator agent, the retry pass and the second look' },
    { title: 'Apply', detail: 'apply_validation.py, section_rerun.py merge, check_research.py on the whole file, import dry run' },
  ],
}

// ---------------------------------------------------------------------------------------------
// Decision record 0003: one section of one Drug, researched again with the current rules. The
// research, claims, verdicts and validated section are written to ai_research/out/sections/<drug>/
// (the main folder's out, also from a worktree); the section is then merged into the Drug's
// validated file (what it held before is kept beside it), the whole file is checked (problems in
// other sections are reported, not blocking) and the import is dry-run. Nothing is imported: the
// import is run by hand after reading the dry run. No Research cost is recorded: no agent here
// has the label "plan" (drugai/cost.py counts only /research-drugs runs).
// ---------------------------------------------------------------------------------------------

const DEMO = 'C:/Users/shami/OneDrive/Desktop/PROJECTS/ayushman project/demo'
const PY = `"${DEMO}/.venv/Scripts/python"`   // the demo's Python, also for a worktree's code
// --keep: reuse the section's research file from an earlier run (it stopped at the checker): no new research, which
// is the costly step; the run starts at the checker and its one fix attempt
const KEEP = typeof args === 'string' && /(^|\s)--keep(\s|$)/.test(args)
const words = typeof args === 'string' ? args.replace(/(^|\s)--keep(?=\s|$)/, ' ').trim().split(/\s+/) : [args && args.drug, args && args.section, args && args.code]
const DRUG = words[0]
const SECTION = words[1]
const CODE = (typeof args === 'string' ? words.slice(2).join(' ') : words[2]) || DEMO   // where the code and the briefs are

const RUN_SCHEMA = {
  type: 'object',
  properties: {
    ok: { type: 'boolean', description: 'true when every command exited 0' },
    output: { type: 'string', description: 'the combined output of the commands, verbatim (trim to the last 4000 characters if longer)' },
  },
  required: ['ok', 'output'],
}

const PLAN_SCHEMA = {
  type: 'object',
  properties: {
    drug: { type: 'string' }, section: { type: 'string' }, keys: { type: 'array', items: { type: 'string' } },
    task: { type: 'string' }, scientific_name: { type: 'string' }, drug_id: { type: 'integer' },
    existing: { type: ['object', 'null'] }, ai_rows: { type: 'object' },
    paths: {
      type: 'object',
      properties: {
        folder: { type: 'string' }, research: { type: 'string' }, claims: { type: 'string' }, verdicts: { type: 'string' },
        claims_retry: { type: 'string' }, verdicts_retry: { type: 'string' }, claims_recheck: { type: 'string' },
        verdicts_recheck: { type: 'string' }, validated_dir: { type: 'string' }, validated_section: { type: 'string' },
        validated: { type: 'string' }, validated_folder: { type: 'string' }, afi: { type: 'string' }, flora: { type: 'string' },
        brief: { type: 'string' }, schema: { type: 'string' }, example: { type: 'string' }, library: { type: 'string' },
      },
      required: ['folder', 'research', 'claims', 'verdicts', 'claims_retry', 'verdicts_retry', 'claims_recheck',
                 'verdicts_recheck', 'validated_dir', 'validated_section', 'validated', 'validated_folder', 'afi', 'flora',
                 'brief', 'schema', 'example', 'library'],
    },
  },
  required: ['drug', 'section', 'keys', 'task', 'scientific_name', 'drug_id', 'existing', 'ai_rows', 'paths'],
}

const q = (path) => `"${path}"`
const script = (name) => `${PY} tools/ai/${name}`

// Token saving (2026-12-22): the steps that only run a command use Haiku. Without a model they inherited the
// session's model (Opus), and their set-up was about 57% of a rerun's cost.
const SHELL_MODEL = 'haiku'

/** Run commands in the code folder; nothing else. */
function run(commands, label, phase) {
  return agent(
    `You run commands for a data pipeline and report what they printed. Do not edit, create or delete any file yourself and do not fix anything.\n` +
      `Working folder: ${CODE}\n` +
      `Run these commands in order, from that folder, each one even if an earlier one failed:\n` +
      commands.map((c) => `  ${c}`).join('\n') +
      `\nReturn ok = true only if every command exited with code 0, and output = everything they printed.`,
    { label, phase, schema: RUN_SCHEMA, effort: 'low', model: SHELL_MODEL },
  )
}

/** The section pack (token saving, 2026-12-22): section_rerun.py plan cut the brief, schema and example to this
 *  section and the library indexes to this Drug; the researcher reads them in place of the whole files. */
function packNote(p) {
  return `SECTION PACK: for this rerun, read these in place of the whole files your instructions name (they hold everything ` +
    `this section needs; do not open the whole files): the brief ${p.paths.brief} (in place of ai_research/briefs/research.md), ` +
    `the schema ${p.paths.schema} (in place of ai_research/schema/drug.schema.json), the example ${p.paths.example} ` +
    `(in place of ai_research/examples/manjista.json), and this Drug's library monographs ${p.paths.library} (in place of ` +
    `ai_research/library/api/index.json and ai_research/library/upi/index.json; an empty "monographs" list means the book has ` +
    `none for this Drug; a volume's PDF is its "file" in its entry's "folder"). Read ai_research/sources.json as usual.`
}

function researchTask(p) {
  const e = p.existing
  const lines = [
    `Working directory: ${CODE}`,
    `Drug: ${p.task}`,
    `Output path: ${p.paths.research}`,
    `This is a SECTION RERUN (decision record 0003; brief, "Section rerun"): research ONLY the section "${p.section}" ` +
      `(the Drug JSON keys ${p.keys.join(', ')}), with the rules as they are now. Write a whole Drug JSON file: the drug block as in ` +
      `${p.paths.validated} (copy it), every other section [] and every name language [] unless the section is names, ` +
      `and searched lines only for this section's targets.`,
    `AFI formulations containing this Drug: ${p.paths.afi}`,
    `Flora pages that name this Drug: ${p.paths.flora}`,
  ]
  if (e) {
    const keys = (e.admin_keys || {})
    const own = p.keys.filter((k) => keys[k]).map((k) => `${k}: ${keys[k].join('; ')}`).join(' | ')
    lines.push(
      `This Drug exists in the demo (Drug ${e.id}, "${e.drug_name}"). The admins' rows of this section stay as they are: ` +
        `leave out what they already have (${own || 'none'})` +
        (p.keys.includes('names') ? `; their names (Latin half, by language): ` +
          (Object.entries(e.admin_names || {}).map(([k, v]) => `${k}: ${v.join('; ')}`).join(' | ') || '(none)') : '') +
        `. Sections empty before the AI import: ${e.empty_sections.join(', ') || '(none)'}; empty fixed headings: ` +
        (Object.entries(e.empty_headings || {}).map(([k, v]) => `${k}: ${v.join(', ')}`).join('; ') || '(none)') + '.',
    )
    if (p.keys.includes('natural_content')) {
      lines.push(`The admins entered ${e.admin_phyto_count || 0} Major Phyto Chemical(s): write at most ${12 - (e.admin_phyto_count || 0)} (E4; decision record 0003, Natural contents).`)
    }
  }
  lines.push(packNote(p),
    `Read ${p.paths.brief} first and follow it exactly, and ai_research/decisions/0003-context/${p.section}.md if it exists ` +
      `(this section's own rules; they win over the brief). Reply with one short line: the output path and how many rows you wrote.`,
  )
  return lines.join('\n')
}

function validatorTask(claims, verdicts, secondPass) {
  return (
    `Working directory: ${CODE}\nRead ai_research/briefs/validator.md first and follow it exactly.` +
    (secondPass ? ' This is a second pass over sources a first pass could not read or did not judge; open them one at a time.' : '') +
    `\nClaims file: ${claims}\nOutput path (verdicts): ${verdicts}\n` +
    `Give a verdict for every source of every claim in that file. Reply with one short line: the output path and the counts of supported, unsupported and unreachable.`
  )
}

// ---------------------------------------------------------------------------------------------
if (!DRUG || !SECTION) {
  return { error: 'args: "<drug slug> <section> [code folder]", e.g. "glycyrrhiza-glabra medical_uses"' }
}

phase('Plan')
const plan = await agent(
  `Working folder: ${CODE}\nRun this command from that folder and return its JSON output exactly as printed (do not edit any file). ` +
    `If it exits with an error, return drug = "ERROR" and put the error in task, with empty values elsewhere:\n` +
    `  ${script('section_rerun.py')} plan ${DRUG} ${SECTION}`,
  { label: 'section plan', phase: 'Plan', schema: PLAN_SCHEMA, effort: 'low', model: SHELL_MODEL },
)
if (!plan || plan.drug === 'ERROR') {
  return { error: 'could not plan the rerun: ' + (plan ? plan.task : 'no answer') }
}
const P = plan.paths
log(`${plan.task}, Drug ${plan.drug_id}: rerun of ${SECTION} (${plan.keys.join(', ')}); AI rows now: ` +
  (Object.entries(plan.ai_rows).map(([b, t]) => `batch ${b}: ` + Object.entries(t).map(([k, n]) => `${k} ${n}`).join(', ')).join('; ') || 'none'))
const stop = (status, detail) => ({ drug: DRUG, section: SECTION, status: 'stopped: ' + status, detail: detail || '' })

phase('Research')
if (KEEP) log(`--keep: reusing ${P.research}; no new research`)
const lookups = KEEP ? { ok: true, output: '' } : await run([`${script('afi_formulations.py')} ${q(plan.task)} --out ${q(P.afi)}`,
  `${script('flora_pages.py')} ${q(plan.task)} --out ${q(P.flora)}`], 'section lookups', 'Research')
if (!lookups || !lookups.ok) return stop('could not list the AFI formulations or the flora pages', lookups ? lookups.output : '')
const done = KEEP ? 'kept' : await agent(researchTask(plan), { label: `section research ${DRUG}`, phase: 'Research', agentType: 'drug-researcher', model: 'sonnet' })
if (done === null) return stop('research agent returned nothing')

const gateCmd = `${script('check_research.py')} ${q(P.research)} --section ${SECTION}`
let g = await run([gateCmd], 'section gate', 'Research')
if (g && !g.ok) {
  await agent(
    `Working directory: ${CODE}\nYour section rerun file ${P.research} (section "${SECTION}") failed the pipeline's checker:\n\n${g.output}\n\n` +
      `Fix exactly the problems marked ERROR, following ${P.brief} (the brief cut to this section; read it in place of ai_research/briefs/research.md) ` +
      `and ai_research/decisions/0003-context/${SECTION}.md if it exists. Do not open the whole brief, schema or library indexes. ` +
      `Ignore the lines marked "OTHER SECTION (not blocking)": those sections are not yours. Remove a claim you cannot cite rather than invent one; ` +
      `for an empty research target add a searched line saying what you searched and why nothing qualified. Write the whole file back and reply with one line.`,
    { label: `section fix ${DRUG}`, phase: 'Research', agentType: 'drug-researcher', model: 'sonnet' },
  )
  g = await run([gateCmd], 'section gate (after fix)', 'Research')
}
if (!g || !g.ok) return stop('the section fails the checker', g ? g.output : 'checker did not run')

phase('Validate')
const listed = await run([`${script('list_claims.py')} ${q(P.research)} --section ${SECTION} --out ${q(P.claims)}`], 'section claims', 'Validate')
if (!listed || !listed.ok) return stop('could not list claims', listed ? listed.output : '')
if ((await agent(validatorTask(P.claims, P.verdicts, false), { label: `section validate ${DRUG}`, phase: 'Validate', agentType: 'drug-validator' })) === null) {
  return stop('validator returned nothing (verdicts may be missing)')
}
let verdictFiles = q(P.verdicts)
const retry = await run([`${script('list_claims.py')} ${q(P.research)} --section ${SECTION} --retry ${q(P.verdicts)} --out ${q(P.claims_retry)}`], 'section retry list', 'Validate')
const retryCount = retry && retry.ok ? retry.output.match(/Wrote (\d+) claims/) : null
if (!retryCount) return stop('could not list the sources to judge again', retry ? retry.output : '')
if (Number(retryCount[1]) > 0) {
  log(`${retryCount[1]} claims to judge again`)
  if ((await agent(validatorTask(P.claims_retry, P.verdicts_retry, true), { label: `section revalidate ${DRUG}`, phase: 'Validate', agentType: 'drug-validator' })) === null) {
    return stop('second validator pass returned nothing')
  }
  verdictFiles += ' ' + q(P.verdicts_retry)
}
const recheck = await run([`${script('list_claims.py')} ${q(P.research)} --section ${SECTION} --recheck ${verdictFiles} --out ${q(P.claims_recheck)}`], 'section recheck list', 'Validate')
const recheckCount = recheck && recheck.ok ? recheck.output.match(/Wrote (\d+) claims/) : null
if (!recheckCount) return stop('could not list the notes for a second look', recheck ? recheck.output : '')
if (Number(recheckCount[1]) > 0) {
  log(`${recheckCount[1]} notes for a second look`)
  const task = validatorTask(P.claims_recheck, P.verdicts_recheck, false) + '\nThis is a SECOND LOOK (validator brief: "Second look"): judge each note sentence by sentence.'
  if ((await agent(task, { label: `section second look ${DRUG}`, phase: 'Validate', agentType: 'drug-validator' })) === null) {
    return stop('second-look validator returned nothing')
  }
  verdictFiles += ' ' + q(P.verdicts_recheck)
}

phase('Apply')
const applied = await run([`${script('apply_validation.py')} ${q(P.research)} ${verdictFiles} --out ${q(P.validated_dir)}`,
  `${script('check_research.py')} ${q(P.validated_section)} --validated --section ${SECTION}`], 'section apply', 'Apply')
if (!applied || !applied.ok) return stop('applying verdicts or checking the validated section failed', applied ? applied.output : '')
const merged = await run([`${script('section_rerun.py')} merge ${DRUG} ${SECTION}`], 'section merge', 'Apply')
if (!merged || !merged.ok) return stop('could not merge the section into the validated file', merged ? merged.output : '')
// the whole file: this section's problems block, the other sections' are reported
const checked = await run([`${script('check_research.py')} ${q(P.validated)} --validated --section ${SECTION}`], 'section check whole file', 'Apply')
const others = checked ? (checked.output.match(/^\d+ problem\(s\) in other sections.*$/m) || [''])[0] : ''
if (!checked || !checked.ok) {
  return stop('the merged file fails the checker in this section (restore it from the .previous file before importing)', checked ? checked.output : '')
}
const dry = await run([`${script('import_drugs.py')} ${q(P.validated_folder)} --replace-section ${SECTION} --drug ${plan.drug_id} --dry-run`], 'section import dry run', 'Apply')
return {
  drug: DRUG, section: SECTION, drug_id: plan.drug_id, status: dry && dry.ok ? 'ready to import' : 'dry run failed',
  summary: (applied.output.match(/^\S+\.json: (\d+ claims.*)$/m) || ['', ''])[1],
  merged: merged.output.trim(), other_sections: others,
  dry_run: dry ? dry.output.slice(-3000) : 'did not run',
  import: `${PY} tools/ai/import_drugs.py ${q(P.validated_folder)} --replace-section ${SECTION} --drug ${plan.drug_id}`,
}
