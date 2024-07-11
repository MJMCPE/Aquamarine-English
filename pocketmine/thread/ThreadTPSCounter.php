<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\thread;

class ThreadTPSCounter{

  private int $tickCounter = 0;
  private array $tickAverage = [];

	public function updateTPS(float $startTime): void{
    $tps = 1 / max(0.01, microtime(true) - $startTime);
		$this->tickAverage[$this->tickCounter % 100] = $tps;
    $this->tickCounter++;
	}

  public function getTPSAverage(): float{
		return round(array_sum($this->tickAverage) / count($this->tickAverage), 2);
	}
}