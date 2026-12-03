<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model;

/**
 * Line diff (Myers algorithm) with a cap on the number of edits, plus context folding for display.
 */
class LineDiff
{
    public const SAME = ' ';
    public const ADDED = '+';
    public const REMOVED = '-';
    public const FOLD = '~';

    /** Lines longer than this are split after each ">" that is followed by "<". */
    private const SPLIT_LENGTH = 200;

    /** Above this number of edits the middle part is shown as removed and added in full. */
    private const MAX_EDITS = 600;

    /**
     * Split text into lines for diffing. Long single-line HTML (Page Builder) is split at tag boundaries.
     *
     * @return string[]
     */
    public function toLines(?string $text): array
    {
        if ($text === null || $text === '') {
            return [];
        }
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $result = [];
        foreach (explode("\n", $text) as $line) {
            if (strlen($line) > self::SPLIT_LENGTH) {
                $parts = preg_split('/(?<=>)(?=<)/', $line);
                foreach (is_array($parts) ? $parts : [$line] as $part) {
                    $result[] = (string)$part;
                }
            } else {
                $result[] = $line;
            }
        }
        return $result;
    }

    /**
     * @param string[] $old
     * @param string[] $new
     * @return array<int, array{0: string, 1: string}> list of [type, line]
     */
    public function diff(array $old, array $new): array
    {
        $old = array_values($old);
        $new = array_values($new);
        $oldCount = count($old);
        $newCount = count($new);

        $start = 0;
        while ($start < $oldCount && $start < $newCount && $old[$start] === $new[$start]) {
            $start++;
        }
        $endOld = $oldCount;
        $endNew = $newCount;
        while ($endOld > $start && $endNew > $start && $old[$endOld - 1] === $new[$endNew - 1]) {
            $endOld--;
            $endNew--;
        }

        $ops = [];
        for ($i = 0; $i < $start; $i++) {
            $ops[] = [self::SAME, $old[$i]];
        }
        $midOld = array_slice($old, $start, $endOld - $start);
        $midNew = array_slice($new, $start, $endNew - $start);
        $middle = $this->myers($midOld, $midNew);
        if ($middle === null) {
            $middle = [];
            foreach ($midOld as $line) {
                $middle[] = [self::REMOVED, $line];
            }
            foreach ($midNew as $line) {
                $middle[] = [self::ADDED, $line];
            }
        }
        foreach ($middle as $op) {
            $ops[] = $op;
        }
        for ($i = $endOld; $i < $oldCount; $i++) {
            $ops[] = [self::SAME, $old[$i]];
        }
        return $ops;
    }

    /**
     * Replace long runs of unchanged lines with one FOLD entry holding the count.
     *
     * @param array<int, array{0: string, 1: string}> $ops
     * @return array<int, array{0: string, 1: string}>
     */
    public function fold(array $ops, int $context = 3): array
    {
        $count = count($ops);
        $keep = array_fill(0, $count, false);
        for ($i = 0; $i < $count; $i++) {
            if ($ops[$i][0] !== self::SAME) {
                for ($j = max(0, $i - $context); $j <= min($count - 1, $i + $context); $j++) {
                    $keep[$j] = true;
                }
            }
        }
        $result = [];
        $hidden = 0;
        for ($i = 0; $i < $count; $i++) {
            if ($keep[$i]) {
                if ($hidden > 0) {
                    $result[] = [self::FOLD, (string)$hidden];
                    $hidden = 0;
                }
                $result[] = $ops[$i];
            } else {
                $hidden++;
            }
        }
        if ($hidden > 0) {
            $result[] = [self::FOLD, (string)$hidden];
        }
        return $result;
    }

    /**
     * @param string[] $a
     * @param string[] $b
     * @return array<int, array{0: string, 1: string}>|null null when the edit count is above MAX_EDITS
     */
    private function myers(array $a, array $b): ?array
    {
        $n = count($a);
        $m = count($b);
        if ($n === 0 && $m === 0) {
            return [];
        }
        $max = min($n + $m, self::MAX_EDITS);
        $v = [1 => 0];
        $trace = [];
        for ($d = 0; $d <= $max; $d++) {
            $trace[] = $v;
            for ($k = -$d; $k <= $d; $k += 2) {
                if ($k === -$d || ($k !== $d && ($v[$k - 1] ?? -1) < ($v[$k + 1] ?? -1))) {
                    $x = $v[$k + 1] ?? 0;
                } else {
                    $x = ($v[$k - 1] ?? 0) + 1;
                }
                $y = $x - $k;
                while ($x < $n && $y < $m && $a[$x] === $b[$y]) {
                    $x++;
                    $y++;
                }
                $v[$k] = $x;
                if ($x >= $n && $y >= $m) {
                    return $this->backtrack($trace, $a, $b);
                }
            }
        }
        return null;
    }

    /**
     * @param array<int, array<int, int>> $trace
     * @param string[] $a
     * @param string[] $b
     * @return array<int, array{0: string, 1: string}>
     */
    private function backtrack(array $trace, array $a, array $b): array
    {
        $x = count($a);
        $y = count($b);
        $ops = [];
        for ($d = count($trace) - 1; $d >= 0; $d--) {
            $v = $trace[$d];
            $k = $x - $y;
            if ($k === -$d || ($k !== $d && ($v[$k - 1] ?? -1) < ($v[$k + 1] ?? -1))) {
                $prevK = $k + 1;
            } else {
                $prevK = $k - 1;
            }
            $prevX = $v[$prevK] ?? 0;
            $prevY = $prevX - $prevK;
            while ($x > $prevX && $y > $prevY) {
                $ops[] = [self::SAME, $a[$x - 1]];
                $x--;
                $y--;
            }
            if ($d > 0) {
                if ($x === $prevX) {
                    $ops[] = [self::ADDED, $b[$y - 1]];
                } else {
                    $ops[] = [self::REMOVED, $a[$x - 1]];
                }
            }
            $x = $prevX;
            $y = $prevY;
        }
        return array_reverse($ops);
    }
}
