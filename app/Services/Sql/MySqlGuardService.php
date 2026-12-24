<?php

namespace App\Services\Sql;

use App\Contracts\SqlGuardInterface;
use App\DTO\SqlGuardResult;

class MySqlGuardService implements SqlGuardInterface
{
    private const MAX_SQL_LENGTH = 10000;

    /**
     * @var array<string, list<string>>
     */
    private const MODE_WHITELISTS = [
        'read' => ['SELECT', 'WITH', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN'],
        'explain' => ['SELECT', 'WITH'],
        'dml' => ['INSERT', 'UPDATE', 'DELETE'],
    ];

    /**
     * @var list<array{pattern: string, label: string}>
     */
    private const ALWAYS_BLOCKED_PATTERNS = [
        ['pattern' => '/\bINTO\s+OUTFILE\b/i', 'label' => 'INTO OUTFILE'],
        ['pattern' => '/\bINTO\s+DUMPFILE\b/i', 'label' => 'INTO DUMPFILE'],
        ['pattern' => '/\bLOAD\s+(?:DATA|XML)\b/i', 'label' => 'LOAD DATA/XML'],
        ['pattern' => '/\bLOAD_FILE\b/i', 'label' => 'LOAD_FILE'],
        ['pattern' => '/\bSLEEP\b/i', 'label' => 'SLEEP'],
        ['pattern' => '/\bBENCHMARK\b/i', 'label' => 'BENCHMARK'],
        ['pattern' => '/\bGET_LOCK\b/i', 'label' => 'GET_LOCK'],
        ['pattern' => '/\bRELEASE_LOCK\b/i', 'label' => 'RELEASE_LOCK'],
        ['pattern' => '/\bRELEASE_ALL_LOCKS\b/i', 'label' => 'RELEASE_ALL_LOCKS'],
        ['pattern' => '/\bIS_FREE_LOCK\b/i', 'label' => 'IS_FREE_LOCK'],
        ['pattern' => '/\bIS_USED_LOCK\b/i', 'label' => 'IS_USED_LOCK'],
        ['pattern' => '/\bDROP\b/i', 'label' => 'DROP'],
        ['pattern' => '/\bALTER\b/i', 'label' => 'ALTER'],
        ['pattern' => '/\bTRUNCATE\b/i', 'label' => 'TRUNCATE'],
        ['pattern' => '/\bCREATE\b/i', 'label' => 'CREATE'],
        ['pattern' => '/\bRENAME\b/i', 'label' => 'RENAME'],
        ['pattern' => '/\bGRANT\b/i', 'label' => 'GRANT'],
        ['pattern' => '/\bREVOKE\b/i', 'label' => 'REVOKE'],
        ['pattern' => '/\bCALL\b/i', 'label' => 'CALL'],
        ['pattern' => '/\bPREPARE\b/i', 'label' => 'PREPARE'],
        ['pattern' => '/\bEXECUTE\b/i', 'label' => 'EXECUTE'],
        ['pattern' => '/\bDEALLOCATE\b/i', 'label' => 'DEALLOCATE'],
        ['pattern' => '/\bUSE\b/i', 'label' => 'USE'],
        ['pattern' => '/\bLOCK\b/i', 'label' => 'LOCK'],
        ['pattern' => '/\bUNLOCK\b/i', 'label' => 'UNLOCK'],
        ['pattern' => '/\bHANDLER\b/i', 'label' => 'HANDLER'],
        ['pattern' => '/\bREPLACE\s+INTO\b/i', 'label' => 'REPLACE INTO'],
        ['pattern' => '/\bINFORMATION_SCHEMA\b/i', 'label' => 'INFORMATION_SCHEMA'],
        ['pattern' => '/\bPERFORMANCE_SCHEMA\b/i', 'label' => 'PERFORMANCE_SCHEMA'],
        ['pattern' => '/\bMYSQL\s*\./i', 'label' => 'mysql.*'],
        ['pattern' => '/\bSYS\s*\./i', 'label' => 'sys.*'],
    ];

    public function inspect(string $sql, string $mode = 'read'): SqlGuardResult
    {
        if (! array_key_exists($mode, self::MODE_WHITELISTS)) {
            return SqlGuardResult::deny("Mode eksekusi '{$mode}' tidak dikenali.");
        }

        if (mb_strlen($sql) > self::MAX_SQL_LENGTH) {
            return SqlGuardResult::deny('Query SQL terlalu panjang. Maksimal 10.000 karakter.');
        }

        $scanned = $this->scanAndStripComments($sql);
        if ($scanned['error'] !== null) {
            return SqlGuardResult::deny($scanned['error']);
        }

        $normalized = $scanned['normalized'];
        $masked = $scanned['masked'];
        $semicolonPositions = $scanned['semicolon_positions'];

        if (count($semicolonPositions) > 1) {
            return SqlGuardResult::deny('Hanya satu perintah SQL yang diperbolehkan dalam satu eksekusi (multi-statement tidak diizinkan).');
        }

        if (count($semicolonPositions) === 1) {
            $pos = $semicolonPositions[0];
            $afterSemicolon = trim(substr($normalized, $pos + 1));
            if ($afterSemicolon !== '') {
                return SqlGuardResult::deny('Hanya satu perintah SQL yang diperbolehkan dalam satu eksekusi (multi-statement tidak diizinkan).');
            }

            $normalized = substr($normalized, 0, $pos);
            $maskedPos = $scanned['masked_semicolon_positions'][0];
            $masked = substr($masked, 0, $maskedPos);
        }

        $normalized = trim($normalized);
        $masked = trim($masked);

        if ($normalized === '') {
            return SqlGuardResult::deny('Query SQL tidak boleh kosong.');
        }

        if (! preg_match('/^([A-Za-z]+)\b/', $masked, $matches)) {
            return SqlGuardResult::deny('Perintah SQL tidak valid atau tidak diawali kata kunci yang dikenali.');
        }

        $statementType = strtoupper($matches[1]);
        $allowedStatements = self::MODE_WHITELISTS[$mode];

        if (! in_array($statementType, $allowedStatements, true)) {
            $allowedText = implode(', ', $allowedStatements);

            return SqlGuardResult::deny(
                "Perintah '{$statementType}' tidak diizinkan pada mode {$mode}. Perintah yang diperbolehkan: {$allowedText}."
            );
        }

        foreach (self::ALWAYS_BLOCKED_PATTERNS as $rule) {
            if (preg_match($rule['pattern'], $masked) === 1) {
                return SqlGuardResult::deny(
                    "Kata kunci atau fungsi '{$rule['label']}' diblokir demi keamanan sandbox."
                );
            }
        }

        if ($mode !== 'dml') {
            if (preg_match('/\bSET\b/i', $masked) === 1) {
                return SqlGuardResult::deny("Kata kunci 'SET' diblokir demi keamanan sandbox.");
            }

            if (preg_match('/\b(INSERT|UPDATE|DELETE)\b/i', $masked, $dmlMatch) === 1) {
                $kw = strtoupper($dmlMatch[1]);

                return SqlGuardResult::deny("Perintah '{$kw}' tidak diizinkan pada mode {$mode}.");
            }
        } else {
            if (preg_match('/\bSET\s+(?:GLOBAL|SESSION|PERSIST|PERSIST_ONLY|TRANSACTION|CHARACTER|NAMES|PASSWORD|DEFAULT|ROLE|RESOURCE)\b/i', $masked) === 1) {
                return SqlGuardResult::deny("Pengaturan variabel 'SET' diblokir demi keamanan sandbox.");
            }

            if (str_contains($masked, '@@')) {
                return SqlGuardResult::deny('Akses variabel sistem (@@) tidak diperbolehkan di sandbox.');
            }
        }

        if ($statementType === 'SHOW' && ! $this->isSafeShowStatement($masked)) {
            return SqlGuardResult::deny(
                'Perintah SHOW di sandbox hanya mendukung SHOW TABLES, SHOW COLUMNS FROM <tabel>, dan SHOW INDEX FROM <tabel>.'
            );
        }

        if (preg_match('/\b(?:FROM|JOIN|INTO|UPDATE|DESCRIBE|DESC)\s+[A-Za-z0-9_]+\s*\.\s*[A-Za-z0-9_]+/i', $masked) === 1) {
            return SqlGuardResult::deny(
                'Akses lintas database (schema.tabel) tidak diperbolehkan. Gunakan nama tabel TokoKita secara langsung.'
            );
        }

        return SqlGuardResult::allow($normalized, $statementType);
    }

    /**
     * Scan SQL character-by-character so comments and semicolons are only interpreted outside string literals.
     *
     * @return array{
     *     normalized: string,
     *     masked: string,
     *     semicolon_positions: list<int>,
     *     masked_semicolon_positions: list<int>,
     *     error: ?string
     * }
     */
    private function scanAndStripComments(string $sql): array
    {
        $length = strlen($sql);
        $normalized = '';
        $masked = '';
        $semicolonPositions = [];
        $maskedSemicolonPositions = [];

        $i = 0;

        while ($i < $length) {
            $ch = $sql[$i];
            $next = ($i + 1 < $length) ? $sql[$i + 1] : '';

            // Single or double quoted string literal
            if ($ch === "'" || $ch === '"') {
                $quote = $ch;
                $literal = $quote;
                $i++;

                while ($i < $length) {
                    $c = $sql[$i];
                    $literal .= $c;

                    if ($c === '\\' && $i + 1 < $length) {
                        $i++;
                        $literal .= $sql[$i];
                        $i++;

                        continue;
                    }

                    if ($c === $quote) {
                        if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                            $i++;
                            $literal .= $sql[$i];
                            $i++;

                            continue;
                        }
                        $i++;

                        break;
                    }

                    $i++;
                }

                $normalized .= $literal;
                $masked .= "''";

                continue;
            }

            // Backtick-quoted identifier: keep intact in normalized, unwrap in masked so blocked schema names are caught
            if ($ch === '`') {
                $rawIdent = '`';
                $innerIdent = '';
                $i++;

                while ($i < $length) {
                    $c = $sql[$i];
                    $rawIdent .= $c;

                    if ($c === '`') {
                        if ($i + 1 < $length && $sql[$i + 1] === '`') {
                            $i++;
                            $rawIdent .= '`';
                            $innerIdent .= '`';
                            $i++;

                            continue;
                        }
                        $i++;

                        break;
                    }

                    $innerIdent .= $c;
                    $i++;
                }

                $normalized .= $rawIdent;
                $masked .= $innerIdent;

                continue;
            }

            // Block comments /* ... */ (reject MySQL executable /*! ... */ and optimizer hint /*+ ... */)
            if ($ch === '/' && $next === '*') {
                $third = ($i + 2 < $length) ? $sql[$i + 2] : '';
                if ($third === '!' || $third === '+') {
                    return [
                        'normalized' => '',
                        'masked' => '',
                        'semicolon_positions' => [],
                        'masked_semicolon_positions' => [],
                        'error' => 'Komentar eksekusi atau hint MySQL (/*!...*/ / /*+...*/) tidak diperbolehkan demi keamanan.',
                    ];
                }

                $closePos = strpos($sql, '*/', $i + 2);
                if ($closePos === false) {
                    return [
                        'normalized' => '',
                        'masked' => '',
                        'semicolon_positions' => [],
                        'masked_semicolon_positions' => [],
                        'error' => 'Komentar blok /* tidak ditutup dengan benar.',
                    ];
                }

                $normalized .= ' ';
                $masked .= ' ';
                $i = $closePos + 2;

                continue;
            }

            // Line comment -- (MySQL requires whitespace, control char, or EOF after --)
            if ($ch === '-' && $next === '-') {
                $third = ($i + 2 < $length) ? $sql[$i + 2] : '';
                if ($third === '' || $third === ' ' || $third === "\t" || $third === "\r" || $third === "\n") {
                    $newlinePos = strpos($sql, "\n", $i + 2);
                    if ($newlinePos === false) {
                        $i = $length;
                    } else {
                        $normalized .= "\n";
                        $masked .= "\n";
                        $i = $newlinePos + 1;
                    }

                    continue;
                }
            }

            // Hash line comment #
            if ($ch === '#') {
                $newlinePos = strpos($sql, "\n", $i + 1);
                if ($newlinePos === false) {
                    $i = $length;
                } else {
                    $normalized .= "\n";
                    $masked .= "\n";
                    $i = $newlinePos + 1;
                }

                continue;
            }

            // Unquoted semicolon
            if ($ch === ';') {
                $semicolonPositions[] = strlen($normalized);
                $maskedSemicolonPositions[] = strlen($masked);
            }

            $normalized .= $ch;
            $masked .= $ch;
            $i++;
        }

        return [
            'normalized' => $normalized,
            'masked' => $masked,
            'semicolon_positions' => $semicolonPositions,
            'masked_semicolon_positions' => $maskedSemicolonPositions,
            'error' => null,
        ];
    }

    private function isSafeShowStatement(string $masked): bool
    {
        if (preg_match('/^SHOW\s+(?:FULL\s+)?TABLES$/i', $masked) === 1) {
            return true;
        }

        if (preg_match('/^SHOW\s+(?:FULL\s+)?(?:COLUMNS|FIELDS)\s+(?:FROM|IN)\s+[A-Za-z0-9_]+$/i', $masked) === 1) {
            return true;
        }

        if (preg_match('/^SHOW\s+(?:INDEX|INDEXES|KEYS)\s+(?:FROM|IN)\s+[A-Za-z0-9_]+$/i', $masked) === 1) {
            return true;
        }

        return false;
    }
}
