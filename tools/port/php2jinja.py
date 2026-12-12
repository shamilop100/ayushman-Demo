"""Convert a PHP page of the AYUSHMAN site into a Jinja template that does the same (the Python port, decision Q9).

    set AYUSHMAN_PHP_ROOT=..\php-final     (a copy of the PHP site from the php-final git tag, see
                                          docs/python-port/porting-an-area.md)
    python tools/port/php2jinja.py ..\php-final\admin\Admin\Diseases\front_end [more files or folders ...]

writes web/phpsite/jinja2/php/<path from admin/> for each file. The template runs with web/legacy/runtime.py:

- inline HTML is copied verbatim;
- every PHP variable ``$x`` is ``php.x`` (one namespace per page, shared with included files, as in PHP);
- assignments are ``{% do php.assign('x', ...) %}``, so they survive loops (Jinja's ``set`` would not);
- operators are PHP's (``eq``, ``ne``, ``cat``, ``truthy`` ... from the runtime), queries are ``query(sql, params)``
  with every value PHP pasted into the SQL text turned into a ``?`` placeholder;
- ``while`` loops run as ``for`` over an endless counter with ``break``; functions become macros, defined first.

Anything the converter does not understand stops it with the file and line, so nothing is converted silently wrong.
The comparison tests (tests/web) prove each converted page gives the same HTML as PHP.
"""
import os
import re
import sys

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
# the PHP site's admin/ folder: PHP is no longer in the demo, so it comes from a copy of the php-final tag
ADMIN = os.path.join(os.environ.get('AYUSHMAN_PHP_ROOT') or os.path.join(os.path.dirname(DEMO), 'php-final'), 'admin')
OUT = os.path.join(DEMO, 'web', 'phpsite', 'jinja2', 'php')

JINJA_KEYWORDS = {'and', 'or', 'not', 'in', 'is', 'if', 'else', 'for', 'true', 'false', 'none', 'True', 'False',
                  'None', 'loop', 'self', 'with', 'import', 'block', 'macro', 'set', 'do', 'include', 'recursive'}
IGNORED_CALLS = {'session_start', 'ob_start', 'ob_end_flush', 'error_reporting', 'ini_set', 'mysqli_close',
                 'date_default_timezone_set', 'set_time_limit', 'mysqli_set_charset', 'session_write_close'}
IGNORED_METHODS = {'close', 'free', 'free_result', 'set_charset', 'store_result'}
KNOWN_FUNCTIONS = {'isset', 'empty', 'count', 'in_array', 'array_push', 'trim', 'strtolower', 'strtoupper',
                   'ucfirst', 'htmlspecialchars', 'nl2br', 'str_replace', 'explode', 'implode', 'strlen', 'intval',
                   'is_numeric', 'header', 'http_response_code', 'session_validation', 'sizeof',
                   'notes_popup_img_src', 'strip_tags', 'rtrim', 'ltrim', 'strcasecmp', 'substr', 'ucwords',
                   'natural_content_categories', 'prepare_notes_with_link', 'array_key_exists', 'is_array',
                   'number_format', 'round', 'str_pad', 'json_encode', 'urlencode', 'rawurlencode', 'basename',
                   'array_intersect'}


class ConvertError(Exception):
    pass


# ---- lexer ---------------------------------------------------------------------------------------------------

OPEN_TAG = re.compile(r'<\?php(?=\s)', re.I)

TOKEN = re.compile(r'''
    (?P<ws>\s+)
  | (?P<comment>//[^\n]*|\#[^\n]*|/\*.*?\*/)
  | (?P<var>\$[A-Za-z_]\w*)
  | (?P<num>\d+\.\d+|\d+)
  | (?P<sq>'(?:[^'\\]|\\.)*')
  | (?P<dq>"(?:[^"\\]|\\.)*")
  | (?P<cast>\((?:int|integer|string|bool|float)\))
  | (?P<name>[A-Za-z_]\w*)
  | (?P<op>===|!==|==|!=|<>|<=|>=|&&|\|\||\+\+|--|\+=|-=|\.=|\*=|->|=>|::|[()\[\]{};,.+\-*/%!<>=?:@&])
''', re.S | re.X)


class Tok:
    def __init__(self, kind, value, line):
        self.kind, self.value, self.line = kind, value, line

    def __repr__(self):
        return '%s(%r)@%d' % (self.kind, self.value, self.line)


def lex(source):
    """Tokens of a whole PHP file; inline HTML is one 'html' token, '?>' ends a statement like ';'."""
    tokens = []
    pos, line = 0, 1
    while pos < len(source):
        m_open = OPEN_TAG.search(source, pos)
        start = m_open.start() if m_open else -1
        short = source.find('<?=', pos)
        if short != -1 and (start == -1 or short < start):
            start = short
        if start == -1:
            tokens.append(Tok('html', source[pos:], line))
            break
        if start > pos:
            tokens.append(Tok('html', source[pos:start], line))
            line += source.count('\n', pos, start)
        is_echo = source.startswith('<?=', start)
        pos = start + (3 if is_echo else 5)
        if is_echo:
            tokens.append(Tok('name', 'echo', line))
        while pos < len(source):
            if source.startswith('?>', pos):
                tokens.append(Tok('op', ';', line))
                pos += 2
                if source.startswith('\n', pos):
                    pos += 1
                    line += 1
                break
            m = TOKEN.match(source, pos)
            if not m:
                raise ConvertError('line %d: cannot read PHP at %r' % (line, source[pos:pos + 40]))
            kind = m.lastgroup
            text = m.group(0)
            if kind == 'comment' and text.startswith(('//', '#')) and '?>' in text:
                text = text[:text.index('?>')]
                pos += len(text)
                line += text.count('\n')
                continue
            pos = m.end()
            if kind not in ('ws', 'comment'):
                tokens.append(Tok(kind, text, line))
            line += text.count('\n')
    tokens.append(Tok('eof', '', line))
    return tokens


# ---- parser --------------------------------------------------------------------------------------------------

class Parser:
    def __init__(self, tokens, path):
        self.toks, self.i, self.path = tokens, 0, path

    def peek(self, offset=0):
        return self.toks[self.i + offset]

    def next(self):
        tok = self.toks[self.i]
        self.i += 1
        return tok

    def at(self, value, kind=None):
        tok = self.peek()
        return tok.value == value and (kind is None or tok.kind == kind) and tok.kind not in ('sq', 'dq', 'html')

    def at_name(self, *names):
        tok = self.peek()
        return tok.kind == 'name' and tok.value.lower() in names

    def expect(self, value):
        tok = self.next()
        if tok.value != value or tok.kind in ('sq', 'dq', 'html'):
            raise self.error('expected %r, found %r' % (value, tok.value), tok)
        return tok

    def error(self, message, tok=None):
        tok = tok or self.peek()
        return ConvertError('%s:%d: %s' % (self.path, tok.line, message))

    # statements
    def program(self):
        body = []
        while self.peek().kind != 'eof':
            body.extend(self.statement())
        return body

    def block(self):
        """A '{ ... }' block, a single statement, or the alternative syntax ': ... endX;' (caller handles)."""
        if self.at('{'):
            self.next()
            body = []
            while not self.at('}'):
                if self.peek().kind == 'eof':
                    raise self.error('missing }')
                body.extend(self.statement())
            self.next()
            return body
        return self.statement()

    def statement(self):
        tok = self.peek()
        if tok.kind == 'html':
            self.next()
            return [('html', tok.value)]
        if self.at(';'):
            self.next()
            return []
        if self.at('{'):
            return self.block()
        if tok.kind == 'name':
            word = tok.value.lower()
            if word in ('echo', 'print'):
                self.next()
                exprs = [self.expr()]
                while self.at(','):
                    self.next()
                    exprs.append(self.expr())
                self.end()
                return [('echo', exprs, tok.line)]
            if word == 'if':
                return [self.if_statement()]
            if word == 'while':
                self.next()
                self.expect('(')
                cond = self.expr()
                self.expect(')')
                return [('while', cond, self.block(), tok.line)]
            if word == 'foreach':
                self.next()
                self.expect('(')
                subject = self.expr()
                if not self.at_name('as'):
                    raise self.error('expected as')
                self.next()
                key, value = None, self.expr()
                if self.at('=>'):
                    self.next()
                    key, value = value, self.expr()
                self.expect(')')
                return [('foreach', subject, key, value, self.block(), tok.line)]
            if word == 'for':
                self.next()
                self.expect('(')
                init = self.expr_list(';')
                self.expect(';')
                cond = self.expr_list(';')
                self.expect(';')
                step = self.expr_list(')')
                self.expect(')')
                return [('for', init, cond, step, self.block(), tok.line)]
            if word in ('include', 'include_once', 'require', 'require_once'):
                self.next()
                path = self.expr()
                self.end()
                return [('include', path, tok.line)]
            if word == 'function':
                self.next()
                name = self.next().value
                self.expect('(')
                params = []
                while not self.at(')'):
                    if self.at('&'):
                        self.next()
                    var = self.next()
                    if var.kind != 'var':
                        raise self.error('function parameter', var)
                    default = None
                    if self.at('='):
                        self.next()
                        default = self.expr()
                    params.append((var.value[1:], default))
                    if self.at(','):
                        self.next()
                self.expect(')')
                return [('function', name, params, self.block(), tok.line)]
            if word == 'return':
                self.next()
                value = None if self.at(';') else self.expr()
                self.end()
                return [('return', value, tok.line)]
            if word in ('break', 'continue'):
                self.next()
                self.end()
                return [(word, tok.line)]
            if word in ('exit', 'die'):
                self.next()
                value = None
                if self.at('('):
                    self.next()
                    if not self.at(')'):
                        value = self.expr()
                    self.expect(')')
                self.end()
                return [('exit', value, tok.line)]
            if word == 'global':
                raise self.error('global is not supported')
            if word == 'else' or word == 'elseif':
                raise self.error('else without if')
        expr = self.expr()
        self.end()
        return [('expr', expr, tok.line)]

    def end(self):
        if self.at(';'):
            self.next()
        elif self.peek().kind in ('html', 'eof') or self.at('}'):
            return
        else:
            raise self.error('expected ; found %r' % self.peek().value)

    def if_statement(self):
        line = self.next().line
        self.expect('(')
        cond = self.expr()
        self.expect(')')
        branches = [(cond, self.block())]
        otherwise = None
        while True:
            # skip html that is only whitespace between "}" and "else" ("<?php } ?>\n<?php else { ?>" is rare)
            if self.at_name('elseif'):
                self.next()
                self.expect('(')
                c = self.expr()
                self.expect(')')
                branches.append((c, self.block()))
            elif self.at_name('else'):
                self.next()
                if self.at_name('if'):
                    self.next()
                    self.expect('(')
                    c = self.expr()
                    self.expect(')')
                    branches.append((c, self.block()))
                else:
                    otherwise = self.block()
                    break
            else:
                break
        return ('if', branches, otherwise, line)

    def expr_list(self, stop):
        items = []
        while not self.at(stop):
            items.append(self.expr())
            if self.at(','):
                self.next()
        return items

    # expressions (precedence climbing)
    BINARY = [
        ('or',), ('xor',), ('and',),
        ('=', '+=', '-=', '.=', '*='),
        ('?',),
        ('||',), ('&&',),
        ('==', '!=', '===', '!==', '<>'),
        ('<', '>', '<=', '>='),
        ('+', '-', '.'),
        ('*', '/', '%'),
    ]

    def expr(self):
        return self.level(0)

    def level(self, n):
        if n == len(self.BINARY):
            return self.unary()
        ops = self.BINARY[n]
        if ops == ('=', '+=', '-=', '.=', '*='):
            left = self.level(n + 1)
            if self.peek().kind == 'op' and self.peek().value in ops:
                op = self.next().value
                return ('assign', op, left, self.level(n))  # right-associative
            return left
        if ops == ('?',):
            cond = self.level(n + 1)
            if self.at('?'):
                self.next()
                yes = self.level(n)
                self.expect(':')
                no = self.level(n)
                return ('ternary', cond, yes, no)
            return cond
        left = self.level(n + 1)
        while True:
            tok = self.peek()
            word = tok.value.lower() if tok.kind == 'name' else tok.value
            if tok.kind in ('op', 'name') and word in ops:
                self.next()
                right = self.level(n + 1)
                left = ('bin', word, left, right)
            else:
                return left

    def unary(self):
        tok = self.peek()
        if tok.kind == 'op' and tok.value in ('!', '-', '@', '+'):
            self.next()
            operand = self.unary()
            return operand if tok.value in ('@', '+') else ('unary', tok.value, operand)
        if tok.kind == 'op' and tok.value in ('++', '--'):
            self.next()
            return ('incdec', tok.value, self.unary(), True)
        if tok.kind == 'cast':
            self.next()
            return ('cast', tok.value[1:-1], self.unary())
        return self.postfix(self.primary())

    def postfix(self, node):
        while True:
            if self.at('['):
                self.next()
                if self.at(']'):
                    self.next()
                    node = ('index', node, None)
                    continue
                key = self.expr()
                self.expect(']')
                node = ('index', node, key)
            elif self.at('->'):
                self.next()
                name = self.next().value
                if self.at('('):
                    node = ('method', node, name, self.args())
                else:
                    node = ('prop', node, name)
            elif self.peek().kind == 'op' and self.peek().value in ('++', '--'):
                node = ('incdec', self.next().value, node, False)
            else:
                return node

    def args(self):
        self.expect('(')
        items = self.expr_list(')')
        self.expect(')')
        return items

    def primary(self):
        tok = self.next()
        if tok.kind == 'var':
            return ('var', tok.value[1:])
        if tok.kind == 'num':
            return ('lit', float(tok.value) if '.' in tok.value else int(tok.value))
        if tok.kind == 'sq':
            return ('lit', re.sub(r"\\([\\'])", r'\1', tok.value[1:-1]))
        if tok.kind == 'dq':
            return ('interp', self.interpolate(tok.value[1:-1], tok))
        if tok.kind == 'op' and tok.value == '(':
            inner = self.expr()
            self.expect(')')
            return inner
        if tok.kind == 'name':
            word = tok.value.lower()
            if word in ('true', 'false', 'null'):
                return ('lit', {'true': True, 'false': False, 'null': None}[word])
            if word == 'array' and self.at('('):
                return ('array', self.array_items(')'))
            if word == '__dir__':
                return ('lit', '/' + os.path.dirname(self.path).replace('\\', '/'))
            if self.at('('):
                return ('call', tok.value, self.args())
            return ('const', tok.value)
        if tok.kind == 'op' and tok.value == '[':
            self.i -= 1
            self.next()
            return ('array', self.array_items(']'))
        raise self.error('unexpected %r' % tok.value, tok)

    def array_items(self, close):
        if close == ')':
            self.expect('(')
        items = []
        while not self.at(close):
            value = self.expr()
            if self.at('=>'):
                self.next()
                items.append((value, self.expr()))
            else:
                items.append((None, value))
            if self.at(','):
                self.next()
        self.expect(close)
        return items

    def interpolate(self, body, tok):
        """A double-quoted string: a list of literal strings and expression nodes."""
        parts, pos, text = [], 0, ''
        escapes = {'n': '\n', 't': '\t', 'r': '\r', '"': '"', '\\': '\\', '$': '$', '0': '\0'}
        while pos < len(body):
            c = body[pos]
            if c == '\\' and pos + 1 < len(body):
                nxt = body[pos + 1]
                text += escapes.get(nxt, '\\' + nxt)
                pos += 2
            elif c == '{' and body.startswith('{$', pos):
                end = body.index('}', pos)
                inner = Parser(lex('<?php ' + body[pos + 1:end] + ';'), self.path)
                if text:
                    parts.append(text)
                    text = ''
                parts.append(inner.expr())
                pos = end + 1
            elif c == '$' and pos + 1 < len(body) and (body[pos + 1].isalpha() or body[pos + 1] == '_'):
                m = re.match(r"\$([A-Za-z_]\w*)(\[(?:'([^']*)'|(\w+)|\$(\w+))\])?", body[pos:])
                if text:
                    parts.append(text)
                    text = ''
                node = ('var', m.group(1))
                if m.group(2):
                    if m.group(3) is not None:
                        node = ('index', node, ('lit', m.group(3)))
                    elif m.group(5):
                        node = ('index', node, ('var', m.group(5)))
                    else:
                        key = m.group(4)
                        node = ('index', node, ('lit', int(key) if key.isdigit() else key))
                parts.append(node)
                pos += m.end()
            else:
                text += c
                pos += 1
        if text:
            parts.append(text)
        return parts


# ---- emitter -------------------------------------------------------------------------------------------------

def jstr(value):
    """A Jinja string literal."""
    return "'" + value.replace('\\', '\\\\').replace("'", "\\'").replace('\n', '\\n').replace('\r', '\\r') + "'"


class Emitter:
    def __init__(self, path):
        self.path = path  # relative to admin/, with '/'
        self.dir = os.path.dirname(path)
        self.prepared = {}  # statement variable -> (sql expression, [param nodes])
        self.functions = []
        self.in_function = False

    def error(self, message, line=None):
        return ConvertError('%s:%s: %s' % (self.path, line or '?', message))

    # names
    def var(self, name):
        if name in ('_GET', '_POST', '_REQUEST', '_SERVER', '_FILES'):
            return name
        if name == 'con':
            return 'con'
        if re.match(r'^[A-Za-z_]\w*$', name) and name not in JINJA_KEYWORDS:
            return 'php.' + name
        return 'php[%s]' % jstr(name)

    # expressions
    def e(self, node):
        kind = node[0]
        if kind == 'lit':
            value = node[1]
            if value is None:
                return 'none'
            if value is True:
                return 'true'
            if value is False:
                return 'false'
            if isinstance(value, str):
                return jstr(value)
            return repr(value)
        if kind == 'var':
            return self.var(node[1])
        if kind == 'const':
            return node[1]
        if kind == 'interp':
            parts = [jstr(p) if isinstance(p, str) else self.e(p) for p in node[1]]
            if len(parts) == 1 and node[1] and isinstance(node[1][0], str):
                return parts[0]
            return 'cat(%s)' % ', '.join(parts) if parts else "''"
        if kind == 'index':
            base = node[1]
            if base == ('var', '_SESSION'):
                return 'session_get(%s)' % self.e(node[2])
            if node[2] is None:
                raise self.error('[] read')
            return '%s[%s]' % (self.e(base), self.e(node[2]))
        if kind == 'bin':
            op, a, b = node[1], node[2], node[3]
            names = {'==': 'eq', '!=': 'ne', '<>': 'ne', '===': 'same', '!==': 'not_same', '<': 'lt', '>': 'gt',
                     '<=': 'le', '>=': 'ge', '+': 'add', '-': 'sub', '*': 'mul', '/': 'div'}
            if op in names:
                return '%s(%s, %s)' % (names[op], self.e(a), self.e(b))
            if op == '.':
                return 'cat(%s, %s)' % (self.e(a), self.e(b))
            if op in ('&&', 'and'):
                return '(truthy(%s) and truthy(%s))' % (self.e(a), self.e(b))
            if op in ('||', 'or'):
                return '(truthy(%s) or truthy(%s))' % (self.e(a), self.e(b))
            if op == '%':
                return '(intval(%s) %% intval(%s))' % (self.e(a), self.e(b))
            raise self.error('operator ' + op)
        if kind == 'unary':
            if node[1] == '!':
                return '(not truthy(%s))' % self.e(node[2])
            return 'neg(%s)' % self.e(node[2])
        if kind == 'cast':
            target = {'int': 'intval', 'integer': 'intval', 'string': 'php_str', 'bool': 'truthy',
                      'float': 'add(0.0, %s)'}[node[1]]
            if '%s' in target:
                return target % self.e(node[2])
            return '%s(%s)' % (target, self.e(node[2]))
        if kind == 'ternary':
            return 'ternary(%s, %s, %s)' % (self.e(node[1]), self.e(node[2]), self.e(node[3]))
        if kind == 'array':
            if all(k is None for k, _ in node[1]):
                return '[%s]' % ', '.join(self.e(v) for _, v in node[1])
            return '{%s}' % ', '.join('%s: %s' % (self.e(k), self.e(v)) for k, v in node[1])
        if kind == 'assign':
            return self.assign_expr(node)
        if kind == 'incdec':
            target = node[2]
            if target[0] != 'var':
                raise self.error('++ on ' + target[0])
            fn = {('++', False): 'post_inc', ('++', True): 'pre_inc', ('--', False): 'post_dec'}[(node[1], node[3])]
            return '%s(php, %s)' % (fn, jstr(target[1]))
        if kind == 'call':
            return self.call(node)
        if kind == 'method':
            return self.method(node)
        if kind == 'prop':
            if node[2] == 'num_rows':
                return 'num_rows(%s)' % self.e(node[1])
            raise self.error('property ->' + node[2])
        raise self.error('expression ' + kind)

    def assign_expr(self, node):
        op, target, value = node[1], node[2], node[3]
        if op != '=':
            fn = {'+=': 'add', '-=': 'sub', '.=': 'cat', '*=': 'mul'}[op]
            value_js = '%s(%s, %s)' % (fn, self.e(target), self.e(node[3]))
        else:
            value_js = self.value_expr(target, value)
        if target == ('var', 'con'):
            return "''"
        if target[0] == 'var':
            return 'php.assign(%s, %s)' % (jstr(target[1]), value_js)
        if target[0] == 'index' and target[1] == ('var', '_SESSION'):
            return 'session_set(%s, %s)' % (self.e(target[2]), value_js)
        if target[0] == 'index' and target[1][0] == 'var':
            key = 'none' if target[2] is None else self.e(target[2])
            return 'set_index(php, %s, %s, %s)' % (jstr(target[1][1]), key, value_js)
        raise self.error('assignment to ' + target[0])

    def value_expr(self, target, value):
        """Special right-hand sides: prepared statements and their results."""
        if value[0] == 'method' and value[1] == ('var', 'con') and value[2] == 'prepare':
            if target[0] != 'var':
                raise self.error('prepare into ' + target[0])
            self.prepared[target[1]] = (self.sql(value[3][0]), [])
            return 'none'
        if value[0] == 'method' and value[2] == 'get_result':
            stmt = value[1]
            if stmt[0] != 'var' or stmt[1] not in self.prepared:
                raise self.error('get_result of an unknown statement')
            return 'php[%s]' % jstr(stmt[1] + '__rows')
        return self.e(value)

    def sql(self, node):
        """A query string: values PHP pasted into it become '?' placeholders. Returns (sql literal, [params])."""
        if node[0] == 'lit' and isinstance(node[1], str):
            return node[1], [('bound',)] * node[1].count('?')
        if node[0] == 'interp':
            sql, params = '', []
            parts = list(node[1])
            i = 0
            while i < len(parts):
                part = parts[i]
                if isinstance(part, str):
                    sql += part
                    params += [('bound',)] * part.count('?')
                    i += 1
                    continue
                if sql.count("'") % 2 == 1:  # the value is inside a quoted SQL string: '...$x...'
                    quote = sql.rfind("'")
                    prefix = sql[quote + 1:]
                    following = parts[i + 1] if i + 1 < len(parts) and isinstance(parts[i + 1], str) else None
                    if following is None or "'" not in following:
                        raise self.error('two pasted values in one quoted SQL string')
                    end = following.index("'")
                    sql = sql[:quote] + '?'
                    params.append(('concat', prefix, part, following[:end]))
                    parts[i + 1] = following[end + 1:]
                else:
                    sql += '?'
                    params.append(('concat', '', part, ''))
                i += 1
            return sql, params
        raise self.error('a query that is not a string literal')

    def sql_call(self, sql_node):
        sql, params = self.sql(sql_node)
        rendered = []
        if any(p[0] == 'bound' for p in params):
            raise self.error("a '?' in a mysqli_query string")
        for kind, prefix, part, suffix in params:
            if prefix or suffix:
                rendered.append('cat(%s, %s, %s)' % (jstr(prefix), self.e(part), jstr(suffix)))
            else:
                rendered.append('php_str(%s)' % self.e(part))
        return 'query(%s, [%s])' % (jstr(sql), ', '.join(rendered))

    def call(self, node):
        name, args = node[1], node[2]
        lower = name.lower()
        if lower == 'mysqli_query':
            return self.sql_call(args[1])
        if lower in ('mysqli_fetch_array', 'mysqli_fetch_assoc', 'mysqli_fetch_row'):
            return 'fetch(%s)' % self.e(args[0])
        if lower == 'mysqli_num_rows':
            return 'num_rows(%s)' % self.e(args[0])
        if lower == 'mysqli_real_escape_string':
            return self.e(args[1])
        if lower == 'mysqli_connect':
            return 'con'
        if lower in ('function_exists', 'defined'):
            return 'false' if lower == 'function_exists' else 'true'
        if lower == 'isset':
            return 'isset(%s)' % ', '.join(self.e(a) for a in args)
        if lower == 'sizeof':
            lower = 'count'
        if lower in ('trim', 'header', 'count', 'empty') or lower in KNOWN_FUNCTIONS:
            return '%s(%s)' % (lower, ', '.join(self.e(a) for a in args))
        if lower in IGNORED_CALLS:
            return "''"
        if lower in self.function_names:
            return '%s(%s)' % (name, ', '.join(self.e(a) for a in args))
        raise self.error('function %s()' % name)

    def method(self, node):
        obj, name, args = node[1], node[2], node[3]
        if obj == ('var', 'con'):
            if name == 'query':
                return self.sql_call(args[0])
            if name == 'real_escape_string':
                return self.e(args[0])
            raise self.error('$con->' + name)
        if name in ('fetch_assoc', 'fetch_array'):
            return 'fetch(%s)' % self.e(obj)
        if name in IGNORED_METHODS:
            return "''"
        raise self.error('->%s()' % name)

    # statements
    def body(self, statements):
        return ''.join(self.s(st) for st in statements)

    def s(self, st):
        kind = st[0]
        if kind == 'html':
            return st[1].replace('{{', "{{ '{{' }}").replace('{%', "{{ '{%' }}").replace('{#', "{{ '{#' }}")
        if kind == 'echo':
            return ''.join('{{ %s }}' % self.e(e) for e in st[1])
        if kind == 'if':
            out = ''
            for index, (cond, body) in enumerate(st[1]):
                out += '{%% %s truthy(%s) %%}' % ('if' if index == 0 else 'elif', self.e(cond)) + self.body(body)
            if st[2] is not None:
                out += '{% else %}' + self.body(st[2])
            return out + '{% endif %}'
        if kind == 'while':
            return ('{%% for _ in forever() %%}{%% if not truthy(%s) %%}{%% break %%}{%% endif %%}' % self.e(st[1])
                    + self.body(st[2]) + '{% endfor %}')
        if kind == 'foreach':
            subject, key, value = st[1], st[2], st[3]
            out = '{%% for _k, _v in items(%s) %%}' % self.e(subject)
            if key is not None:
                out += '{%% do php.assign(%s, _k) %%}' % jstr(key[1])
            out += '{%% do php.assign(%s, _v) %%}' % jstr(value[1])
            return out + self.body(st[4]) + '{% endfor %}'
        if kind == 'for':
            init, cond, step, body = st[1], st[2], st[3], st[4]
            if any(s[0] == 'continue' for s in body):
                raise self.error('continue in for', st[5])
            out = ''.join('{%% do %s %%}' % self.e(x) for x in init)
            out += '{% for _ in forever() %}'
            for c in cond:
                out += '{%% if not truthy(%s) %%}{%% break %%}{%% endif %%}' % self.e(c)
            out += self.body(body) + ''.join('{%% do %s %%}' % self.e(x) for x in step)
            return out + '{% endfor %}'
        if kind == 'include':
            return '{%% include resolve(%s, %s) %%}' % (self.e(st[1]), jstr(self.dir))
        if kind == 'function':
            return ''  # emitted first, see convert()
        if kind == 'return':
            if st[1] is not None:
                if not self.in_function:
                    raise self.error('return with a value outside a function', st[2])
                return '{{ %s }}' % self.e(st[1])  # the function is only used as echo f(...): print the value
            return ''
        if kind in ('break', 'continue'):
            return '{%% %s %%}' % kind
        if kind == 'exit':
            return '{{ php_exit(%s) }}' % ('' if st[1] is None else self.e(st[1]))
        if kind == 'expr':
            return self.expr_statement(st[1], st[2])
        raise self.error('statement ' + kind)

    def expr_statement(self, node, line):
        if node[0] == 'method':
            obj, name, args = node[1], node[2], node[3]
            if name == 'bind_param':
                if obj[0] != 'var' or obj[1] not in self.prepared:
                    raise self.error('bind_param of an unknown statement', line)
                self.prepared[obj[1]] = (self.prepared[obj[1]][0], args[1:])
                return ''
            if name == 'execute':
                if obj[0] != 'var' or obj[1] not in self.prepared:
                    raise self.error('execute of an unknown statement', line)
                (sql, markers), bound = self.prepared[obj[1]]
                bound = list(bound)
                values = []
                for marker in markers:
                    if marker[0] == 'bound':
                        if not bound:
                            raise self.error('fewer bound values than ? placeholders', line)
                        values.append(self.e(bound.pop(0)))
                    else:
                        _, prefix, part, suffix = marker
                        values.append('cat(%s, %s, %s)' % (jstr(prefix), self.e(part), jstr(suffix)))
                if bound:
                    raise self.error('more bound values than ? placeholders', line)
                return '{%% do php.assign(%s, query(%s, [%s], true)) %%}' % (
                    jstr(obj[1] + '__rows'), jstr(sql), ', '.join(values))
            if name in IGNORED_METHODS:
                return ''
        if node[0] == 'call' and node[1].lower() in IGNORED_CALLS:
            return ''
        if node[0] == 'call' and node[1].lower() in ('header', 'session_validation', 'http_response_code') \
                or node[0] == 'call' and node[1] in self.function_names:
            if node[0] == 'call' and self.returns_value.get(node[1]):
                return '{%% do %s %%}' % self.e(node)  # called only for its value: print nothing
            return '{{ %s }}' % self.e(node)
        if node[0] in ('assign', 'incdec', 'call', 'method'):
            return '{%% do %s %%}' % self.e(node)
        raise self.error('statement expression ' + node[0], line)

    def function(self, st):
        _, name, params, body, line = st
        returns = [x for x in body if x[0] == 'return' and x[1] is not None]
        if len(returns) > 1 or (returns and body[-1] is not returns[-1]):
            raise self.error('function %s returns a value before its end' % name, line)
        if returns and any(x[0] in ('html', 'echo') for x in body):
            raise self.error('function %s both prints and returns' % name, line)
        args = ', '.join(p for p, _ in params)
        out = '{%% macro %s(%s) %%}{%% set php = Php() %%}' % (name, args)
        out += ''.join('{%% do php.assign(%s, %s) %%}' % (jstr(p), p) for p, _ in params)
        self.in_function = True
        try:
            return out + self.body(body) + '{% endmacro %}'
        finally:
            self.in_function = False


def collect_functions(statements):
    """Every function definition, also those inside if blocks (PHP functions are global once defined)."""
    found = []
    for st in statements:
        if st[0] == 'function':
            found.append(st)
        elif st[0] == 'if':
            for _, body in st[1]:
                found += collect_functions(body)
            if st[2]:
                found += collect_functions(st[2])
    return found


def collect_calls(node, names):
    """Names of the functions called anywhere in a statement/expression tree."""
    if isinstance(node, tuple):
        if node and node[0] == 'call' and isinstance(node[1], str):
            names.add(node[1])
        for item in node:
            collect_calls(item, names)
    elif isinstance(node, list):
        for item in node:
            collect_calls(item, names)
    return names


def collect_includes(node, found):
    """Base names of the files a statement tree includes with a literal path."""
    if isinstance(node, tuple):
        if node and node[0] == 'include' and node[1][0] == 'lit':
            found.add(os.path.basename(str(node[1][1])))
        for item in node:
            collect_includes(item, found)
    elif isinstance(node, list):
        for item in node:
            collect_includes(item, found)
    return found


_REGISTRY = None


def registry():
    """function name -> the PHP files (relative to admin/) that define it."""
    global _REGISTRY
    if _REGISTRY is None:
        _REGISTRY = {}
        pattern = re.compile(r'^\s*function\s+([A-Za-z_]\w*)\s*\(', re.M)
        for root, _, files in os.walk(ADMIN):
            if any(part in root for part in ('vendor', 'tinymce', 'assets')):
                continue
            for name in files:
                if name.endswith('.php'):
                    full = os.path.join(root, name)
                    text = open(full, encoding='utf-8', errors='replace').read()
                    for m in pattern.finditer(text):
                        _REGISTRY.setdefault(m.group(1), []).append(os.path.relpath(full, ADMIN).replace(os.sep, '/'))
    return _REGISTRY


def macro_template(path):
    return 'php/' + path + '.macros'


def _returns_value(path, name):
    source = open(os.path.join(ADMIN, path), encoding='utf-8').read()
    for f in collect_functions(Parser(lex(source), path).program()):
        if f[1] == name:
            return any(x[0] == 'return' and x[1] is not None for x in f[3])
    return False


def convert_functions_only(path):
    """Only the functions of a PHP file, for '<file>.macros'; the file's own template is hand-written."""
    source = open(os.path.join(ADMIN, path), encoding='utf-8').read()
    statements = Parser(lex(source), path).program()
    functions = collect_functions(statements)
    emitter = Emitter(path)
    emitter.function_names = {f[1] for f in functions}
    emitter.returns_value = {f[1]: any(x[0] == 'return' and x[1] is not None for x in f[3]) for f in functions}
    banner = '{#- Converted from the functions of admin/%s by tools/port/php2jinja.py --functions-only. #}\n' % path
    return banner + ''.join(emitter.function(f) for f in functions)


def convert(path):
    """Convert one PHP file (path relative to admin/): (template text, macros text or None).

    A file's functions go to '<file>.macros' (importing a template runs its top level, which a page must not)."""
    source = open(os.path.join(ADMIN, path), encoding='utf-8').read()
    statements = Parser(lex(source), path).program()
    emitter = Emitter(path)
    functions = collect_functions(statements)
    own = {f[1] for f in functions}
    called = collect_calls(statements, set())
    includes = collect_includes(statements, set())
    imports = {}
    for name in sorted(called - own):
        definers = registry().get(name)
        if not definers or name.lower() in KNOWN_FUNCTIONS:
            continue
        area = '/'.join(path.split('/')[:2]) + '/'
        if len(definers) > 1:
            definers = [d for d in definers if d.startswith(area)] or definers
        if len(definers) > 1:
            chosen = [d for d in definers if os.path.basename(d) in includes]
            if len(chosen) != 1:
                raise ConvertError('%s: %s() is defined in %s; cannot tell which one' % (path, name, definers))
            definers = chosen
        imports.setdefault(definers[0], []).append(name)
    emitter.function_names = own | {n for names in imports.values() for n in names}
    emitter.returns_value = {f[1]: any(x[0] == 'return' and x[1] is not None for x in f[3]) for f in functions}
    for definer, names in imports.items():
        for n in names:
            emitter.returns_value[n] = _returns_value(definer, n)
    macros = ''.join(emitter.function(f) for f in functions) if functions else None
    head = ''
    if functions:
        # including the file a second time redeclares its functions: a PHP fatal error that ends the page
        head += '{{ declare_functions(%s) }}' % jstr(path)
        head += '{%% from %s import %s with context %%}' % (jstr(macro_template(path)), ', '.join(sorted(own)))
    for definer, names in sorted(imports.items()):
        head += '{%% from %s import %s with context %%}' % (jstr(macro_template(definer)), ', '.join(sorted(names)))
    body = emitter.body(statements)
    banner = '{#- Converted from admin/%s by tools/port/php2jinja.py. Do not edit: convert again. #}\n' % path
    return banner + head + body, (banner + macros if macros is not None else None)


def output_path(path):
    return os.path.join(OUT, path.replace('/', os.sep))


def main(paths):
    failed = 0
    functions_only = '--functions-only' in paths
    expanded = []
    for given in [p for p in paths if p != '--functions-only']:
        if os.path.isdir(given):  # a folder: every .php file under it
            for root, _, files in os.walk(given):
                expanded += [os.path.join(root, f) for f in sorted(files) if f.endswith('.php')]
        else:
            expanded.append(given)
    paths = expanded
    for given in paths:
        if functions_only:
            path = os.path.relpath(os.path.abspath(given), ADMIN).replace(os.sep, '/')
            try:
                macros = convert_functions_only(path)
            except ConvertError as error:
                print('FAILED', error)
                failed += 1
                continue
            target = output_path(path)
            os.makedirs(os.path.dirname(target), exist_ok=True)
            with open(target + '.macros', 'w', encoding='utf-8', newline='\n') as f:
                f.write(macros)
            print('ok (functions only)', path)
            continue
        path = os.path.relpath(os.path.abspath(given), ADMIN).replace('\\', '/')
        try:
            text, macros = convert(path)
        except ConvertError as error:
            print('FAILED', error)
            failed += 1
            continue
        target = output_path(path)
        os.makedirs(os.path.dirname(target), exist_ok=True)
        with open(target, 'w', encoding='utf-8', newline='\n') as f:
            f.write(text)
        if macros is not None:
            with open(target + '.macros', 'w', encoding='utf-8', newline='\n') as f:
                f.write(macros)
        print('ok', path)
    return 1 if failed else 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
