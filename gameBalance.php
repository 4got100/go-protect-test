<?php
/**
 * Ищет уязвимости в игровом балансе.
 * 
 * Читает данные из stdin:
 * - первая строка - количество предметов, количество вариантов обмена)
 * - варианты обмена - откуда, куда, стоимость.
 * 
 * Пример ввода:
 * 7 14
 * 1 5 5
 * 5 6 4
 * 5 4 3
 * 4 2 -3
 * 2 5 -2
 * 1 2 0
 * 3 7 1
 * 6 7 3
 * 5 7 -1
 * 1 6 4
 * 3 6 -2
 * 2 3 5
 * 6 4 2
 * 1 3 6
 * 
 * Выводит YES и последовательность обмена, если найден способ бесконечного
 * получения золота, или NO, если система сбалансирована.
 */
function checkGameBalance() {
    $stdin = fopen('php://stdin', 'r');

    $line = fgets($stdin);
    if (!$line) return;
    list($totalItems, $totalRules) = array_map('intval', preg_split('/\s+/', trim($line)));

    // Граф
    $exchangeMap = [];
    for ($i = 0; $i < $totalRules; $i++) {
        $line = fgets($stdin);
        if (!$line) break;
        $data = array_map('intval', preg_split('/\s+/', trim($line)));
        if (count($data) < 3) continue;
        $exchangeMap[$data[0]][] = ['target' => $data[1], 'cost' => $data[2]];
    }
    fclose($stdin);

    $minCost          = array_fill(1, $totalItems, 0);
    $previousItem     = array_fill(1, $totalItems, 0);
    $isInActiveChain  = array_fill(1, $totalItems, false);
    $isAlreadyChecked = array_fill(1, $totalItems, false);
    $exploitCycle     = null;

    // Рекурсивный поиск цикла
    $findExploit = function($current) use (
        &$exchangeMap, &$minCost, &$previousItem, 
        &$isInActiveChain, &$isAlreadyChecked, &$exploitCycle, &$findExploit
    ) {
        $isAlreadyChecked[$current] = true;
        $isInActiveChain[$current]  = true;

        if (isset($exchangeMap[$current])) {
            foreach ($exchangeMap[$current] as $rule) {
                $next = $rule['target'];
                $cost = $rule['cost'];

                // Если новый путь обмена обходится дешевле, чем все предыдущие
                if ($minCost[$next] > $minCost[$current] + $cost) {
                    $minCost[$next] = $minCost[$current] + $cost;
                    $previousItem[$next] = $current;

                    // Если встретили предмет, который уже есть в текущей цепочке
                    if ($isInActiveChain[$next]) {
                        $path = [];
                        $temp = $current;
                        // Раскручиваем цепочку назад по сохраненным родителям
                        while ($temp != $next) {
                            $path[] = $temp;
                            $temp = $previousItem[$temp];
                        }
                        $path[] = $next;
                        $exploitCycle = array_reverse($path); // Разворачиваем, чтобы путь шел в правильной последовательности
                        return true;
                    }
                    if ($findExploit($next)) return true;
                }
            }
        }

        $isInActiveChain[$current] = false;
        return false;
    };

    // Запуск проверки для всех предметов
    for ($i = 1; $i <= $totalItems; $i++) {
        if (!$isAlreadyChecked[$i] && $findExploit($i)) break;
    }

    // Вывод результата
    if ($exploitCycle) {
        echo "YES\n";
        $minId = min($exploitCycle); // Ищем минимальный ID
        $startPos = array_search($minId, $exploitCycle);
        $res = [];
        $count = count($exploitCycle);
        for ($i = 0; $i < $count; $i++) {
            $res[] = $exploitCycle[($startPos + $i) % $count];
        }
        $res[] = $minId;
        echo implode(" ", $res) . "\n";
    } else {
        echo "NO\n";
    }
}

checkGameBalance();
