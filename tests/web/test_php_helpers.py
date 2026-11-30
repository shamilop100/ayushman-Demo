"""web/legacy/php.py reproduces the PHP 7 behaviour the ported pages depend on."""
import decimal

from legacy.php import (php_bool, php_eq, php_float, php_in_array, php_intval, php_str,
                        php_unserialize_session)


def test_echo():
    assert php_str(None) == '' and php_str(True) == '1' and php_str(False) == ''
    assert php_str(3) == '3' and php_str(decimal.Decimal('1.50')) == '1.50'
    assert php_float(1.0) == '1' and php_float(0.1) == '0.1' and php_float(1e25) == '1.0E+25'
    assert php_str(b'Megh - \xe0\xa4\xae') == 'Megh - म'


def test_loose_equality_php7():
    assert php_eq(None, '') and php_eq(None, 0) and not php_eq(None, '0')
    assert php_eq('1', 1) and php_eq('1.0', '1') and php_eq('abc', 0), 'PHP 7: a non-numeric string == 0'
    assert not php_eq('', 362) and not php_eq('abc', 'ABC')
    assert php_eq(0, False) and not php_eq('0', '')
    assert php_in_array(0, ['a']) and not php_in_array(1, [0, 2])


def test_truthiness_and_intval():
    assert not php_bool('0') and not php_bool('') and not php_bool(None) and php_bool('0.0') and php_bool(' ')
    assert php_intval('362abc') == 362 and php_intval(None) == 0 and php_intval('abc') == 0 and php_intval(' 7') == 7


def test_session_file():
    data = ('login_id|s:4:"test";uer_id|i:1;CLIENT_IP|s:9:"127.0.0.1";USER_ROLES|a:2:{i:0;i:1;i:1;s:1:"2";}'
            'MASTER|b:1;x|N;f|d:0.5;').encode()
    values = php_unserialize_session(data)
    assert values == {'login_id': 'test', 'uer_id': 1, 'CLIENT_IP': '127.0.0.1', 'USER_ROLES': {0: 1, 1: '2'},
                      'MASTER': True, 'x': None, 'f': 0.5}
    assert php_unserialize_session('n|s:4:"मa";'.encode()) == {'n': 'मa'}, 's: counts bytes, not characters'
