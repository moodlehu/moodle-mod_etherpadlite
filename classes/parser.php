<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_etherpadlite;

/**
 * A utility class for parsing PHP serialized strings into native PHP values.
 *
 * @package   mod_etherpadlite
 * @copyright 2026 Andreas Grabs <moodle@grabs-edv.de>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class parser {
    /**
     * Parses a PHP serialized string and returns the corresponding PHP value.
     *
     * Supports the following types:
     * - null (N)
     * - boolean (b)
     * - integer (i)
     * - double (d)
     * - string (s)
     * - array (a)
     * - object (O)
     *
     * @param string $s The serialized string to parse
     * @param int $maxdepth Maximum allowed nesting depth (default: 3)
     * @return mixed The parsed PHP value
     * @throws \Exception If the input is malformed or exceeds max depth
     */
    public static function parse_serialized(string $s, int $maxdepth = 3) {
        $pos = 0;
        $len = strlen($s);
        $depth = 0;

        // Read a "type:..." header up to and including the next ':' or ';'.
        $readuntil = function (string $delimiters) use (&$pos, $len, $s): string {
            $start = $pos;
            while ($pos < $len && strpos($delimiters, $s[$pos]) === false) {
                $pos++;
            }
            if ($pos >= $len) {
                throw new \Exception('Unexpected end of serialized data');
            }
            $token = substr($s, $start, $pos - $start);
            $pos++; // Consume the delimiter.
            return $token;
        };

        $parsevalue = null;
        $parsevalue = function () use (&$parsevalue, &$pos, &$depth, $len, $s, $readuntil, $maxdepth) {
            if ($pos >= $len) {
                throw new \Exception('Unexpected end of serialized data');
            }
            $type = $s[$pos];
            $pos++;

            if ($type !== 'N') {
                // Every type except null is followed by a ':' separator.
                if ($s[$pos] !== ':') {
                    throw new \Exception('Expected ":" at position ' . $pos);
                }
                $pos++;
            }

            switch ($type) {
                case 'N': // A null value: "N;".
                    if ($s[$pos] !== ';') {
                        throw new \Exception('Malformed null at position ' . ($pos - 1));
                    }
                    $pos++;
                    return null;

                case 'b': // Boolean value: "b:0;" or "b:1;".
                    $val = $readuntil(';');
                    return $val === '1';

                case 'i': // Integer: "i:123;".
                    $val = $readuntil(';');
                    return (int) $val;

                case 'd': // Double value: "d:1.5;" (also INF, -INF, NAN).
                    $val = $readuntil(';');
                    if ($val === 'INF') {
                        return INF;
                    };
                    if ($val === '-INF') {
                        return -INF;
                    };
                    if ($val === 'NAN') {
                        return NAN;
                    };
                    return (float) $val;

                case 's': // String value: "s:LEN:\"...\";" (LEN is the byte length).
                    $strlen = (int) $readuntil(':');
                    if ($s[$pos] !== '"') {
                        throw new \Exception('Malformed string at position ' . $pos);
                    }
                    $pos++;
                    $str = substr($s, $pos, $strlen);
                    $pos += $strlen;
                    if (substr($s, $pos, 2) !== '";') {
                        throw new \Exception('Malformed string terminator at position ' . $pos);
                    }
                    $pos += 2;
                    return $str;

                case 'a': // Array value: "a:COUNT:{key;value;...}".
                    $count = (int) $readuntil(':');
                    if ($s[$pos] !== '{') {
                        throw new \Exception('Malformed array at position ' . $pos);
                    }
                    $pos++;
                    $depth++;
                    if ($depth > $maxdepth) {
                        throw new \Exception('Maximum nesting depth of ' . $maxdepth . ' exceeded at position ' . $pos);
                    }
                    $arr = [];
                    for ($i = 0; $i < $count; $i++) {
                        $key = $parsevalue();
                        $value = $parsevalue();
                        $arr[$key] = $value;
                    }
                    $depth--;
                    if ($s[$pos] !== '}') {
                        throw new \Exception('Malformed array end at position ' . $pos);
                    }
                    $pos++;
                    return $arr;

                case 'O': // Object value: "O:LEN:\"ClassName\":COUNT:{prop;value;...}".
                    $namelen = (int) $readuntil(':');
                    if ($s[$pos] !== '"') {
                        throw new \Exception('Malformed object at position ' . $pos);
                    }
                    $pos++;
                    $pos += $namelen;
                    if (substr($s, $pos, 2) !== '":') {
                        throw new \Exception('Malformed object name terminator at position ' . $pos);
                    }
                    $pos += 2;
                    $count = (int) $readuntil(':');
                    if ($s[$pos] !== '{') {
                        throw new \Exception('Malformed object body at position ' . $pos);
                    }
                    $pos++;
                    $depth++;
                    if ($depth > $maxdepth) {
                        throw new \Exception('Maximum nesting depth of ' . $maxdepth . ' exceeded at position ' . $pos);
                    }
                    // The example only uses stdClass; fall back to stdClass for anything else.
                    $obj = new \stdClass();
                    for ($i = 0; $i < $count; $i++) {
                        $prop = $parsevalue();
                        $value = $parsevalue();
                        $obj->{$prop} = $value;
                    }
                    $depth--;
                    if ($s[$pos] !== '}') {
                        throw new \Exception('Malformed object end at position ' . $pos);
                    }
                    $pos++;
                    return $obj;

                default:
                    throw new \Exception('Unsupported type "' . $type . '" at position ' . ($pos - 1));
            }
        };

        $result = $parsevalue();
        if ($pos !== $len) {
            throw new \Exception('Trailing data after position ' . $pos);
        }
        return $result;
    }
}
