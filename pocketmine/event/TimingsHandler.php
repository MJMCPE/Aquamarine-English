<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\event;

use pocketmine\command\defaults\TimingsCommand;
use pocketmine\entity\Living;
use pocketmine\plugin\PluginManager;
use pocketmine\Server;

class TimingsHandler {

	/** @var TimingsHandler[] */
	private static array $HANDLERS = [];

	private string $name;
	private string $defultName;
	private ?TimingsHandler $parent = null;

	private int $count = 0;
	private int $curCount = 0;
	private float $start = 0;
	private int $timingDepth = 0;
	private float $totalTime = 0;
	private float $curTickTotal = 0;
	private int $violations = 0;
	private float $peak = 0;

	/**
	 * @param string				 $name
	 * @param TimingsHandler $parent
	 */
	public function __construct($name, TimingsHandler $parent = null){
		$this->name = $name;
		$this->defultName = $name;
		if($parent !== null){
			$this->parent = $parent;
		}

		self::$HANDLERS[spl_object_id($this)] = $this;
	}

	/**
	 * @param $fp
	 */
	public static function printTimings($fp){
		fwrite($fp, "Minecraft" . PHP_EOL);

		foreach(self::$HANDLERS as $timings){
			if($timings->count === 0){
				continue;
			}

			$avg = $timings->totalTime / $timings->count;
			fwrite($fp, "    " . $timings->name . " Time: " . round($timings->totalTime * 1000000000) . " Count: " . $timings->count . " Avg: " . round($avg * 1000000000) . " Violations: " . $timings->violations . " RecordId: 0" . " ParentRecordId: none" . " TimerId: 0" . " Ticks: 0" . " Peak: " . round($timings->peak * 1000000000) . PHP_EOL);
		}
		
		fwrite($fp, "# Version " . Server::getInstance()->getVersion() . PHP_EOL);
		fwrite($fp, "# PocketMine-MP " . Server::getInstance()->getName() . " " . Server::getInstance()->getPocketMineVersion() . PHP_EOL);

		$entities = 0;
		$livingEntities = 0;
		foreach(Server::getInstance()->getLevels() as $level){
			$entities += count($level->getEntities());
			foreach($level->getEntities() as $e){
				if($e instanceof Living){
					++$livingEntities;
				}
			}
		}

		fwrite($fp, "# Entities " . $entities . PHP_EOL);
		fwrite($fp, "# LivingEntities " . $livingEntities . PHP_EOL);
		fwrite($fp, "# FormatVersion 3" . PHP_EOL);
	}

	public static function getPeaks(): array{
		$peaks = [];
		foreach(self::$HANDLERS as $timing){
			if($timing->count === 0){
				continue;
			}

			$peaks[$timing->name] = $timing->getPeak();
		}
		return $peaks;
	}

	public static function reload(): void{
		if(Server::getInstance()->getPluginManager()->useTimings()){
			foreach(self::$HANDLERS as $timings){
				$timings->reset();
			}
			TimingsCommand::$timingStart = microtime(true);
		}
	}

	/**
	 * @param bool $measure
	 */
	public static function tick($measure = true): void{
		if(PluginManager::$useTimings){
			if($measure){
				foreach(self::$HANDLERS as $timings){
					if($timings->curTickTotal > 0.05){
						$timings->violations += round($timings->curTickTotal / 0.05);
					}
					$timings->curTickTotal = 0;
					$timings->curCount = 0;
					$timings->timingDepth = 0;
				}
			}else{
				foreach(self::$HANDLERS as $timings){
					$timings->totalTime -= $timings->curTickTotal;
					$timings->count -= $timings->curCount;

					$timings->curTickTotal = 0;
					$timings->curCount = 0;
					$timings->timingDepth = 0;
				}
			}
		}
	}

	public function startTiming(): void{
		if(PluginManager::$useTimings and ++$this->timingDepth === 1){
			$this->start = microtime(true);
			if($this->parent !== null and ++$this->parent->timingDepth === 1){
				$this->parent->start = $this->start;
			}
		}
	}

	public function stopTiming(): void{
		if(PluginManager::$useTimings){
			if(--$this->timingDepth !== 0 or $this->start === 0){
				return;
			}

			$diff = microtime(true) - $this->start;
			if($diff > $this->peak){
				$this->peak = $diff;
			}
			$this->totalTime += $diff;
			$this->curTickTotal += $diff;
			++$this->curCount;
			++$this->count;
			$this->start = 0;
			if($this->parent !== null){
				$this->parent->stopTiming();
			}
		}
	}

	public function reset(): void{
		$this->count = 0;
		$this->curCount = 0;
		$this->violations = 0;
		$this->curTickTotal = 0;
		$this->totalTime = 0;
		$this->start = 0;
		$this->timingDepth = 0;
		$this->peak = 0;
	}

	public function remove(): void{
		unset(self::$HANDLERS[spl_object_id($this)]);
	}

	public function setName(string $name): void{
		$this->name = $name;
	}

	public function addName(string $name): void{
		$this->name = $this->name . " " . $name;
	}

	public function getName(): string{
		return $this->name;
	}

	public function getDefultName(): string{
		return $this->defultName;
	}

	public function getPeak(): float{
		return $this->peak;
	}
}
