<?php
/*
 * Validate a decoded Drug JSON document against ai_research/schema/drug.schema.json.
 * No Composer on the demo, so this is a small JSON Schema (draft-07) validator for exactly the
 * keywords that schema uses: type, enum, properties, required, additionalProperties:false,
 * items and local $ref ("#/definitions/..."). Any other keyword is an error, so the schema
 * cannot silently outgrow the validator.
 *
 * Documents are PHP arrays as json_decode($json, true) returns them: a JSON object and a
 * JSON array are both PHP arrays; a list (keys 0..n-1) counts as "array", any array as "object".
 */

const DRUG_SCHEMA_KEYWORDS = array('$schema', '$id', 'title', 'description', 'type', 'enum', 'properties',
    'required', 'additionalProperties', 'items', '$ref', 'definitions');

function drug_schema_path()
{
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'ai_research' . DIRECTORY_SEPARATOR . 'schema' . DIRECTORY_SEPARATOR . 'drug.schema.json';
}

/** @return array the decoded schema */
function drug_schema_load($path = null)
{
    $path = $path ?: drug_schema_path();
    $json = @file_get_contents($path);
    $schema = $json === false ? null : json_decode($json, true);
    if (!is_array($schema)) {
        throw new RuntimeException("cannot read schema $path");
    }
    return $schema;
}

/** @return string[] error messages ("$" is the document root, e.g. "$.lab_values[0].type"); empty when valid */
function drug_schema_validate($doc, array $schema)
{
    $errors = array();
    drug_schema_check($doc, $schema, $schema, '$', $errors);
    return $errors;
}

function drug_schema_json($v)
{
    return json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function drug_schema_is_list($v)
{
    return is_array($v) && ($v === array() || array_keys($v) === range(0, count($v) - 1));
}

function drug_schema_type_of($v)
{
    if ($v === null) return 'null';
    if (is_bool($v)) return 'boolean';
    if (is_int($v)) return 'integer';
    if (is_float($v)) return 'number';
    if (is_string($v)) return 'string';
    return drug_schema_is_list($v) ? 'array' : 'object';
}

function drug_schema_has_type($v, $type)
{
    switch ($type) {
        case 'null': return $v === null;
        case 'boolean': return is_bool($v);
        case 'integer': return is_int($v);
        case 'number': return is_int($v) || is_float($v);
        case 'string': return is_string($v);
        case 'array': return drug_schema_is_list($v);
        case 'object': return is_array($v);
    }
    throw new RuntimeException("schema: unknown type \"$type\"");
}

function drug_schema_check($v, array $node, array $root, $path, array &$errors)
{
    foreach (array_keys($node) as $k) {
        if (!in_array($k, DRUG_SCHEMA_KEYWORDS, true)) {
            throw new RuntimeException("schema: unsupported keyword \"$k\" at $path");
        }
    }

    if (isset($node['$ref'])) {
        if (!preg_match('~^#/definitions/([A-Za-z0-9_]+)$~', $node['$ref'], $m) || !isset($root['definitions'][$m[1]])) {
            throw new RuntimeException("schema: unresolvable \$ref {$node['$ref']} at $path");
        }
        drug_schema_check($v, $root['definitions'][$m[1]], $root, $path, $errors);
    }

    if (isset($node['type'])) {
        $ok = false;
        foreach ((array) $node['type'] as $t) {
            $ok = $ok || drug_schema_has_type($v, $t);
        }
        if (!$ok) {
            $errors[] = "$path: expected " . implode(' or ', (array) $node['type']) . ', got ' . drug_schema_type_of($v);
            return;
        }
    }

    if (array_key_exists('enum', $node) && !in_array($v, $node['enum'], true)) {
        $errors[] = "$path: " . drug_schema_json($v) . ' is not one of ' . drug_schema_json($node['enum']);
        return;
    }

    if (isset($node['properties']) || isset($node['required']) || isset($node['additionalProperties'])) {
        if (!is_array($v)) {
            return; // a type error was already reported, or the schema allows non-objects here
        }
        foreach (isset($node['required']) ? $node['required'] : array() as $key) {
            if (!array_key_exists($key, $v)) {
                $errors[] = "$path: missing required key \"$key\"";
            }
        }
        $props = isset($node['properties']) ? $node['properties'] : array();
        foreach ($v as $key => $child) {
            $key = (string) $key;
            if (isset($props[$key])) {
                drug_schema_check($child, $props[$key], $root, "$path.$key", $errors);
            } elseif (isset($node['additionalProperties']) && $node['additionalProperties'] === false) {
                $errors[] = "$path: unexpected key \"$key\"";
            }
        }
    }

    if (isset($node['items']) && drug_schema_is_list($v)) {
        foreach ($v as $i => $child) {
            drug_schema_check($child, $node['items'], $root, $path . '[' . $i . ']', $errors);
        }
    }
}
