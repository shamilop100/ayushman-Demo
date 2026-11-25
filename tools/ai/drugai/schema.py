"""Validate a decoded Drug JSON document against ai_research/schema/drug.schema.json.

A small JSON Schema (draft-07) validator for exactly the keywords that schema uses: type, enum,
properties, required, additionalProperties:false, items and local $ref ("#/definitions/...").
Any other keyword is an error, so the schema cannot silently outgrow the validator.
Documents are read as PHP reads them (see php.py): a list counts as "array", any dict or list as "object".
"""
import json
import os
import re

from . import php
from .paths import DEMO_DIR

KEYWORDS = ('$schema', '$id', 'title', 'description', 'type', 'enum', 'properties',
            'required', 'additionalProperties', 'items', '$ref', 'definitions')


class SchemaError(RuntimeError):
    pass


def default_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'schema', 'drug.schema.json')


def load(path=None):
    """The decoded schema."""
    path = path or default_path()
    try:
        with open(path, encoding='utf-8') as f:
            schema = json.load(f)
    except (OSError, ValueError):
        schema = None
    if not isinstance(schema, dict):
        raise SchemaError('cannot read schema %s' % path)
    return schema


def validate(doc, schema):
    """Error messages ("$" is the document root, e.g. "$.lab_values[0].type"); empty when valid."""
    errors = []
    _check(doc, schema, schema, '$', errors)
    return errors


def type_of(v):
    if v is None:
        return 'null'
    if isinstance(v, bool):
        return 'boolean'
    if isinstance(v, int):
        return 'integer'
    if isinstance(v, float):
        return 'number'
    if isinstance(v, str):
        return 'string'
    return 'array' if php.is_list(v) else 'object'


def has_type(v, t):
    if t == 'null':
        return v is None
    if t == 'boolean':
        return isinstance(v, bool)
    if t == 'integer':
        return isinstance(v, int) and not isinstance(v, bool)
    if t == 'number':
        return isinstance(v, (int, float)) and not isinstance(v, bool)
    if t == 'string':
        return isinstance(v, str)
    if t == 'array':
        return php.is_list(v)
    if t == 'object':
        return php.is_array(v)
    raise SchemaError('schema: unknown type "%s"' % t)


def _as_list(v):
    return v if isinstance(v, list) else [v]


def _check(v, node, root, path, errors):
    for k in node:
        if k not in KEYWORDS:
            raise SchemaError('schema: unsupported keyword "%s" at %s' % (k, path))

    if '$ref' in node:
        m = re.fullmatch(r'#/definitions/([A-Za-z0-9_]+)', node['$ref'])
        if not m or m.group(1) not in root.get('definitions', {}):
            raise SchemaError('schema: unresolvable $ref %s at %s' % (node['$ref'], path))
        _check(v, root['definitions'][m.group(1)], root, path, errors)

    if 'type' in node:
        if not any(has_type(v, t) for t in _as_list(node['type'])):
            errors.append('%s: expected %s, got %s' % (path, ' or '.join(_as_list(node['type'])), type_of(v)))
            return

    if 'enum' in node and not php.in_array_strict(v, node['enum']):
        errors.append('%s: %s is not one of %s' % (path, php.json_encode(v), php.json_encode(node['enum'])))
        return

    if 'properties' in node or 'required' in node or 'additionalProperties' in node:
        if not php.is_array(v):
            return  # a type error was already reported, or the schema allows non-objects here
        keys = [str(k) for k in (range(len(v)) if isinstance(v, list) else v.keys())]
        for key in node.get('required', []):
            if key not in keys:
                errors.append('%s: missing required key "%s"' % (path, key))
        props = node.get('properties', {})
        for key, child in zip(keys, php.values(v)):
            if key in props:
                _check(child, props[key], root, '%s.%s' % (path, key), errors)
            elif node.get('additionalProperties', None) is False:
                errors.append('%s: unexpected key "%s"' % (path, key))

    if 'items' in node and php.is_list(v):
        for i, child in enumerate(php.values(v)):
            _check(child, node['items'], root, '%s[%d]' % (path, i), errors)
