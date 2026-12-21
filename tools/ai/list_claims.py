"""List every claim of a research (Drug JSON) file with its sources, for the validator agent (ticket 07).
Ported from PHP (ticket 18).

  .venv\\Scripts\\python tools\\ai\\list_claims.py ai_research\\out\\research\\vitex-negundo.json [--out <file>]
      [--retry <earlier verdicts.json>] [--library <index.json>]
--retry lists only the (claim, source) pairs the earlier verdicts left unreachable or did not judge.
--recheck <verdicts.json> [...] (decision record 0002, E5 second look): only the notes of more than one sentence that
no source supported, even in part, so the validator can judge them again sentence by sentence.
A library volume source gets `local` (file, page, monograph pages): the validator reads the PDF.
--section <section> (a section rerun, decision record 0003): only the claims of that section (drugai/sections.py).
"""
import sys

from drugai import cli
from drugai import export
from drugai import library as lib
from drugai import schema
from drugai import sections
from drugai import validation


def main(argv):
    cli.setup()
    usage = ('Usage: .venv\\Scripts\\python tools\\ai\\list_claims.py <research.json> [--out <claims.json>] '
             '[--retry <verdicts.json>] [--library <index.json>] [--section <section>]\n')
    args = argv[1:]
    file = out = retry = library_path = section = None
    recheck = []
    i = 0
    while i < len(args):
        a = args[i]
        if a == '--out' and i + 1 < len(args):
            i += 1
            out = args[i]
        elif a == '--recheck' and i + 1 < len(args):
            while i + 1 < len(args) and args[i + 1][:2] != '--':
                i += 1
                recheck.append(args[i])
        elif a == '--retry' and i + 1 < len(args):
            i += 1
            retry = args[i]
        elif a == '--library' and i + 1 < len(args):
            i += 1
            library_path = args[i]
        elif a == '--section' and i + 1 < len(args) and args[i + 1] in sections.GROUPS:
            i += 1
            section = args[i]
        elif file is None and a[:2] != '--':
            file = a
        else:
            cli.err(usage)
            return 1
        i += 1
    if file is None:
        cli.err(usage)
        return 1
    doc = export.with_defaults(cli.read_json(file))
    if not isinstance(doc, (dict, list)) or schema.validate(doc, schema.load()):
        cli.err('list_claims: %s is not a valid Drug JSON file (run check_research.py)\n' % file)
        return 1
    try:
        library = lib.load(library_path)
    except RuntimeError as e:
        cli.err('list_claims: %s\n' % e)
        return 1
    claims = validation.claims(doc)
    if section is not None:
        claims = [c for c in claims if sections.owns(section, c['path'])]
    for c in claims:
        c['sources'] = [lib.annotate(s, doc['drug']['scientific_name'], library) for s in c['sources']]
    if retry is not None:
        earlier = cli.read_json(retry)
        if not isinstance(earlier, dict) or not isinstance(earlier.get('verdicts'), (list, dict)):
            cli.err('list_claims: %s is not a verdicts file\n' % retry)
            return 1
        if earlier.get('file') is None or earlier['file'] != cli.basename(file):
            cli.err('list_claims: %s is for %s, not %s\n' % (retry, cli.plain(earlier.get('file')), cli.basename(file)))
            return 1
        verdict_of = {}
        for v in (earlier['verdicts'] if isinstance(earlier['verdicts'], list) else earlier['verdicts'].values()):
            key = '%s\n%s' % (v.get('path') if v.get('path') is not None else '', v.get('source') if v.get('source') is not None else '')
            verdict_of[key] = v['verdict'] if v.get('verdict') is not None else ''
        again = []
        for c in claims:
            c['sources'] = [s for s in c['sources']
                            if verdict_of.get(c['path'] + '\n' + validation.source_key(s), 'unreachable') == 'unreachable']
            if c['sources']:
                again.append(c)
        claims = again
    if recheck:
        verdicts = []
        for vf in recheck:
            data = cli.read_json(vf)
            if not isinstance(data, dict) or not isinstance(data.get('verdicts'), (list, dict)):
                cli.err('list_claims: %s is not a verdicts file\n' % vf)
                return 1
            verdicts += data['verdicts'] if isinstance(data['verdicts'], list) else list(data['verdicts'].values())
        claims = validation.recheck_claims(claims, verdicts)
    text = cli.pretty({'file': cli.basename(file), 'claims': claims}) + '\n'
    if out is not None:
        folder = cli.dirname(out)
        if not cli.makedirs(folder):
            cli.err('list_claims: cannot create %s\n' % folder)
            return 1
        if not cli.write(out, text):
            cli.err('list_claims: cannot write %s\n' % out)
            return 1
        sources = sum(len(c['sources']) for c in claims)
        cli.out('Wrote %d claims (%d sources to judge) to %s\n' % (len(claims), sources, out))
    else:
        cli.out(text)
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
