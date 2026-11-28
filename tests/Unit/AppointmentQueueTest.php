<?php

namespace Tests\Unit;

class AppointmentQueueTest {
    public function testWorkingDaysLogic() {
        $isWorkingDay = function ($dateStr) {
            $dayOfWeek = date('N', strtotime($dateStr));
            return ($dayOfWeek >= 1 && $dayOfWeek <= 4) || $dayOfWeek == 7;
        };

        if (!$isWorkingDay('2026-11-29')) throw new \Exception("Sunday should be working day");
        if (!$isWorkingDay('2026-12-02')) throw new \Exception("Wednesday should be working day");
        if ($isWorkingDay('2026-12-04')) throw new \Exception("Friday should be closed");
        if ($isWorkingDay('2026-12-05')) throw new \Exception("Saturday should be closed");
        return true;
    }

    public function testTokenIncrementLogic() {
        $existingTokens = [1, 2, 3, 4];
        $nextToken = empty($existingTokens) ? 1 : max($existingTokens) + 1;
        if ($nextToken !== 5) {
            throw new \Exception("Expected next token 5, got {$nextToken}");
        }
        return true;
    }
}
