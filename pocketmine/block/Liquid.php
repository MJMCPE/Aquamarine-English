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

namespace pocketmine\block;


use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\level\particle\SmokeParticle;
use pocketmine\level\sound\FizzSound;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use function array_fill;
use function intdiv;
use function lcg_value;
use function min;

abstract class Liquid extends Transparent{

	/** @var int */
	public $adjacentSources = 0;

	/** @var Vector3|null */
	protected $flowVector = null;

	/** @var int[] */
	private $flowCostVisited = [];

	private const CAN_FLOW_DOWN = 1;
	private const CAN_FLOW = 0;
	private const BLOCKED = -1;

	/** @var Vector3[] */
  private static $flowVectors = [];
  /** @var bool[] */
	private static $flowCache = [];
	private static $cacheHits = 0;
	private static $cacheMisses = 0;

	/**
	 * @return bool
	 */
	public function hasEntityCollision(){
		return true;
	}

	/**
	 * @param Item $item
	 *
	 * @return bool
	 */
	public function isBreakable(Item	$item): bool{
		return false;
	}

	/**
	 * @return bool
	 */
	public function canBeReplaced(): bool{
		return true;
	}

	public function canBeFlowedInto(): bool{
		return true;
	}

	/**
	 * @return bool
	 */
	public function isSolid(){
		return false;
	}

	public function getHardness(): float{
		return 100;
	}

	protected function recalculateBoundingBox(){
		return null;
	}

	abstract public function getStillForm() : Block;

	abstract public function getFlowingForm() : Block;

	abstract public function getBucketFillSound() : int;

	abstract public function getBucketEmptySound() : int;

	/**
	 * @return float|int
	 */
	public function getFluidHeightPercent(){
		$d = $this->meta;
		if($d >= 8){
			$d = 0;
		}

		return ($d + 1) / 9;
	}

	/**
	 * @param Vector3 $pos
	 *
	 * @return int
	 */
	protected function getFlowDecay(Block $block) : int{
		if($block->getId() !== $this->getId()){
			return -1;
		}

			return $block->getDamage();
	}

	protected function getEffectiveFlowDecay(Block $block) : int{
		if($block->getId() !== $this->getId()){
			return -1;
		}

		$decay = $block->getDamage();

		if($decay >= 8){
			$decay = 0;
		}

		return $decay;
	}

	public function clearCaches() : void{
		parent::clearCaches();
		$this->flowVector = null;
	}

  public function getFlowVector(): Vector3
	{
		$hash = Level::blockHash($this->x, $this->y, $this->z);
		
		// Кэширование векторов течения
		if(isset(self::$flowVectors[$hash])) {
			self::$cacheHits++;
			return self::$flowVectors[$hash];
		}
		self::$cacheMisses++;

		$vector = new Vector3(0, 0, 0);
		$decay = $this->getEffectiveFlowDecay($this);

		// Оптимизированный цикл проверки соседних блоков
		$directions = [
			[$this->x - 1, $this->y, $this->z],
			[$this->x + 1, $this->y, $this->z],
			[$this->x, $this->y, $this->z - 1],
			[$this->x, $this->y, $this->z + 1]
		];

		foreach($directions as $dir) {
			$sideBlock = $this->level->getBlockAt($dir[0], $dir[1], $dir[2]);
			$blockDecay = $this->getEffectiveFlowDecay($sideBlock);

			if($blockDecay < 0) {
				if(!$this->canFlowInto($sideBlock)) continue;
				
				$bottomBlock = $this->level->getBlockAt($dir[0], $dir[1] - 1, $dir[2]);
				$bottomDecay = $this->getEffectiveFlowDecay($bottomBlock);
				
				if($bottomDecay >= 0) {
					$realDecay = $bottomDecay - ($decay - 8);
					$vector->x += ($dir[0] - $this->x) * $realDecay;
					$vector->y += ($dir[1] - $this->y) * $realDecay;
					$vector->z += ($dir[2] - $this->z) * $realDecay;
				}
			} else {
				$realDecay = $blockDecay - $decay;
				$vector->x += ($dir[0] - $this->x) * $realDecay;
				$vector->y += ($dir[1] - $this->y) * $realDecay;
				$vector->z += ($dir[2] - $this->z) * $realDecay;
			}
		}

		if($this->getDamage() >= 8) {
			$collision = false;
			foreach($directions as $dir) {
				if(!$this->canFlowInto($this->level->getBlockAt($dir[0], $dir[1], $dir[2]))) {
					$collision = true;
					break;
				}
			}
			if($collision) {
				$vector = $vector->normalize()->add(0, -6, 0);
			}
		}

		$normalized = $vector->normalize();
		self::$flowVectors[$hash] = $normalized;
		
		// Очистка кэша если он слишком большой
		if(count(self::$flowVectors) > 10000) {
				self::$flowVectors = [];
		}
		
		return $normalized;
	}

	protected function canFlowInto(Block $block): bool
	{
		$blockId = $block->getId();
		
		// Быстрая проверка для самых распространенных случаев
		if($blockId === BlockIds::AIR) return true;
		if($blockId === $this->getId()) return true;
		
		// Кэширование результатов проверки
		$hash = Level::blockHash($block->x, $block->y, $block->z) . ":" . $this->getId();
		
		if(isset(self::$flowCache[$hash])) {
				return self::$flowCache[$hash];
		}
		
		$result = $block->canBeFlowedInto() && !($block instanceof Liquid && $block->getDamage() === 0);
		self::$flowCache[$hash] = $result;
		
		// Очистка кэша если он слишком большой
		if(count(self::$flowCache) > 5000) {
			self::$flowCache = [];
		}
		
		return $result;
	}

	/**
	 * @param Entity	$entity
	 * @param Vector3 $vector
	 */
	public function addVelocityToEntity(Entity $entity, Vector3 $vector){
		if($entity->canBeMovedByCurrents()){
			$flow = $this->getFlowVector();
			$vector->x += $flow->x;
			$vector->y += $flow->y;
			$vector->z += $flow->z;
		}
	}

	abstract public function tickRate() : int;

	/**
	 * Returns how many liquid levels are lost per block flowed horizontally. Affects how far the liquid can flow.
	 *
	 * @return int
	 */
	public function getFlowDecayPerBlock() : int{
		return 1;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param int $type
	 *
	 * @return bool|int
	 */
	public function onUpdate($type) {
    if($type === Level::BLOCK_UPDATE_NORMAL) {
			$this->checkForHarden();
			$this->level->scheduleDelayedBlockUpdate($this, $this->tickRate());
			return $type;
    } elseif($type === Level::BLOCK_UPDATE_SCHEDULED) {
			$decay = $this->getDamage();
			$multiplier = $this->getFlowDecayPerBlock();
			
			// Оптимизация: пропуск обработки если блок не изменился
			$bottomBlock = $this->level->getBlockAt($this->x, $this->y - 1, $this->z);
			if($decay === 0 && $bottomBlock->getId() === $this->getId() && $bottomBlock->getDamage() === 0) {
				return $type;
			}

			if($decay > 0) {
				// Оптимизированный поиск минимального decay
				$minDecay = 15;
				$this->adjacentSources = 0;
				
				$directions = [
					[$this->x, $this->y, $this->z - 1],
					[$this->x, $this->y, $this->z + 1],
					[$this->x - 1, $this->y, $this->z],
					[$this->x + 1, $this->y, $this->z]
				];
				
				foreach($directions as $dir) {
					$block = $this->level->getBlockAt($dir[0], $dir[1], $dir[2]);
					$blockDecay = $this->getFlowDecay($block);
					
					if($blockDecay >= 0) {
							if($blockDecay === 0) $this->adjacentSources++;
							if($blockDecay >= 8) $blockDecay = 0;
							if($blockDecay < $minDecay) $minDecay = $blockDecay;
					}
				}
				
				$newDecay = $minDecay + $multiplier;
				if($newDecay >= 8 || $minDecay < 0) $newDecay = -1;
				
				// Проверка блока сверху
				$topBlock = $this->level->getBlockAt($this->x, $this->y + 1, $this->z);
				if(($topFlowDecay = $this->getFlowDecay($topBlock)) >= 0) {
					$newDecay = $topFlowDecay | 0x08;
				}
				
				// Особый случай для воды с источниками
				if($this->adjacentSources >= 2 && $this instanceof Water) {
					$bottomDecay = $this->getFlowDecay($bottomBlock);
					if($bottomBlock->isSolid() || ($bottomBlock instanceof Water && $bottomDecay === 0)) {
						$newDecay = 0;
					}
				}
				
				if($newDecay !== $decay) {
					if($newDecay < 0) {
						$this->level->setBlock($this, new Air(), true);
					} else {
						$this->level->setBlock($this, Block::get($this->id, $newDecay), true);
						$this->level->scheduleDelayedBlockUpdate($this, $this->tickRate());
					}
				}
			}
			
			// Оптимизированное распространение вниз
			if($decay >= 0) {
				$this->flowIntoBlock($bottomBlock, $decay | 0x08);
				
				if($decay === 0 || !$bottomBlock->canBeFlowedInto()) {
					$adjacentDecay = $decay >= 8 ? 1 : ($decay + $multiplier);
					
					if($adjacentDecay < 8) {
						$flags = $this->getOptimalFlowDirections();
						$flowDirections = [
							[$this->x - 1, $this->y, $this->z],
							[$this->x + 1, $this->y, $this->z],
							[$this->x, $this->y, $this->z - 1],
							[$this->x, $this->y, $this->z + 1]
						];
						
						foreach($flags as $i => $flag) {
							if($flag) {
								$this->flowIntoBlock(
									$this->level->getBlockAt($flowDirections[$i][0], $flowDirections[$i][1], $flowDirections[$i][2]),
									$adjacentDecay
								);
							}
						}
					}
				}
				$this->checkForHarden();
			}
			return $type;
	  }
    return false;
  }

	/**
	 * @param Block $block
	 * @param			 $newFlowDecay
	 */
	protected function flowIntoBlock(Block $block, int $newFlowDecay) : void
	{
    $blockId = $block->getId();
    
    // Быстрая проверка для воздуха
    if($blockId === BlockIds::AIR) {
			$this->level->setBlock($block, Block::get($this->id, $newFlowDecay), true);
			$this->level->scheduleDelayedBlockUpdate($block, $this->tickRate());
			return;
    }
    
    if($this->canFlowInto($block) && $blockId !== $this->id) {
			if($block instanceof Lava) {
				$this->triggerLavaMixEffects($block);
			} elseif($blockId !== BlockIds::AIR) {
				$this->level->useBreakOn($block);
			}
			
			$this->level->setBlock($block, Block::get($this->id, $newFlowDecay), true);
			$this->level->scheduleDelayedBlockUpdate($block, $this->tickRate());
    }
  }

  private function calculateFlowCost(int $x, int $y, int $z, int $accumulatedCost, int $maxCost, int $originOpposite, int $lastOpposite) : int {
    if($accumulatedCost >= $maxCost) {
      return $accumulatedCost;
    }
    
    $minCost = 1000;
    $directions = [
			[0, $x - 1, $y, $z, $originOpposite === 0 ? -1 : 0],
			[1, $x + 1, $y, $z, $originOpposite === 1 ? -1 : 1],
			[2, $x, $y, $z - 1, $originOpposite === 2 ? -1 : 2],
			[3, $x, $y, $z + 1, $originOpposite === 3 ? -1 : 3]
    ];
    
    foreach($directions as $dir) {
			if($dir[4] === -1 || $dir[4] === ($lastOpposite ^ 0x01)) {
				continue;
			}
			
			$hash = Level::blockHash($dir[1], $dir[2], $dir[3]);
			if(!isset($this->flowCostVisited[$hash])) {
				$block = $this->level->getBlockAt($dir[1], $dir[2], $dir[3]);
				if(!$this->canFlowInto($block)) {
					$this->flowCostVisited[$hash] = self::BLOCKED;
					continue;
				}
				
				$bottomBlock = $this->level->getBlockAt($dir[1], $dir[2] - 1, $dir[3]);
				$this->flowCostVisited[$hash] = $bottomBlock->canBeFlowedInto() ? self::CAN_FLOW_DOWN : self::CAN_FLOW;
			}
			
			if($this->flowCostVisited[$hash] === self::CAN_FLOW_DOWN) {
				return $accumulatedCost;
			}
			
			if($this->flowCostVisited[$hash] === self::CAN_FLOW) {
				$cost = $this->calculateFlowCost($dir[1], $dir[2], $dir[3], $accumulatedCost + 1, $maxCost, $originOpposite, $dir[4]);
				if($cost < $minCost) $minCost = $cost;
				if($minCost === $accumulatedCost + 1) break; // Нашли минимально возможный cost
			}
    }
    
    return $minCost;
  }

	/**
	 * @return bool[]
	 */
  private function getOptimalFlowDirections() : array
	{
    $flowCost = [1000, 1000, 1000, 1000];
    $maxCost = (int)(4 / $this->getFlowDecayPerBlock());
    $minCost = 1000;
    
    $directions = [
			[0, $this->x - 1, $this->y, $this->z],
			[1, $this->x + 1, $this->y, $this->z],
			[2, $this->x, $this->y, $this->z - 1],
			[3, $this->x, $this->y, $this->z + 1]
    ];
    
    foreach($directions as $dir) {
			$i = $dir[0];
			$block = $this->level->getBlockAt($dir[1], $dir[2], $dir[3]);
			
			if(!$this->canFlowInto($block)) {
				continue;
			}
			
			$bottomBlock = $this->level->getBlockAt($dir[1], $dir[2] - 1, $dir[3]);
			if($bottomBlock->canBeFlowedInto()) {
				$flowCost[$i] = 0;
				$minCost = 0;
				break; // Нашли оптимальное направление вниз - дальше можно не проверять
			} elseif($maxCost > 0) {
				$cost = $this->calculateFlowCost($dir[1], $dir[2], $dir[3], 1, $maxCost, $i ^ 0x01, $i ^ 0x01);
				$flowCost[$i] = $cost;
				if($cost < $minCost) $minCost = $cost;
			}
    }
    
    // Если нашли направление вниз - возвращаем только его
    if($minCost === 0) {
			return [
				$flowCost[0] === 0,
				$flowCost[1] === 0,
				$flowCost[2] === 0,
				$flowCost[3] === 0
			];
    }
    
    return [
			$flowCost[0] === $minCost,
			$flowCost[1] === $minCost,
			$flowCost[2] === $minCost,
			$flowCost[3] === $minCost
    ];
  }

	private function getSmallestFlowDecay(Block $block, int $decay) : int{
		$blockDecay = $this->getFlowDecay($block);

		if($blockDecay < 0){
			return $decay;
		}elseif($blockDecay === 0){
			++$this->adjacentSources;
		}elseif($blockDecay >= 8){
			$blockDecay = 0;
		}

		return ($decay >= 0 && $blockDecay >= $decay) ? $decay : $blockDecay;
	}

	protected function checkForHarden(){

	}

	protected function liquidCollide(Block $cause, Block $result) : bool{
		//TODO: add events

		$this->level->setBlock($this, $result, true, true);
		$this->level->broadcastLevelSoundEvent($this->add(0.5, 0.5, 0.5), LevelSoundEventPacket::SOUND_FIZZ, (int) ((2.6 + (lcg_value() - lcg_value()) * 0.8) * 1000));
		return true;
	}

	/**
	 * @param Item $item
	 *
	 * @return array
	 */
	public function getDrops(Item $item = null) : array{
		return [];
	}

	/**
	 * Creates fizzing sound and smoke. Used when lava flows over block or mixes with water.
	 *
	 * @param Vector3 $pos
	 */
	protected function triggerLavaMixEffects(Vector3 $pos){
		$this->level->addSound(new FizzSound($pos->add(0.5, 0.5, 0.5), 2.5 + mt_rand(0, 1000) / 1000 * 0.8));

		for($i = 0; $i < 8; ++$i){
			$this->level->addParticle(new SmokeParticle($pos->add(mt_rand(0, 80) / 100, 0.5, mt_rand(0, 80) / 100)));
		}
	}
}
