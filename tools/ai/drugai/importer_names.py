"""Name normalisation the importer and the checker share (drug_import.php's ai_import_normalise_*)."""
import regex

from . import php


def normalise_scientific(name):
    """"Rubia cordifolia L." -> "rubia cordifolia": genus + species epithet, lowercase, no author or punctuation."""
    words = regex.split(r'\s+', php.trim(regex.sub(r'[^\p{L}\s-]+', ' ', php.mb_strtolower(name))))
    return ' '.join(words[:2])


def normalise_name(name):
    """Common names and other names compare trimmed and case-insensitive."""
    return php.trim(regex.sub(r'\s+', ' ', php.mb_strtolower(name)))
