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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\block;

use Threaded, pocketmine\Thread;
use pocketmine\math\Vector3;

class RedstoneCalculationTask extends Thread{

	private bool $running = true;
	private string $name;
	private Threaded $internalQueue;
	private Threaded $externalQueue;

	public function __construct(string $name, string $path){
		$this->name = $name;
		$this->path = $path;
		$this->externalQueue = new Threaded;
		$this->internalQueue = new Threaded;
	}

	public function pushMainToThread(Block $block, $break = false): void{
    $block = clone $block;
    $block->level = null;
    $block->break = $break;
		$block->clearCaches();
		$this->internalQueue[] = $block;
	}

	public function readMainToThread(): ?Block{
		return $this->internalQueue->shift();
	}

	public function pushThreadToMain(Block $block): void{
		$this->externalQueue[] = $block;
	}

	public function readThreadToMain(): ?Block{
		return $this->externalQueue->shift();
	}

	public function getBlockAt($x, float $y = 0, float $z = 0): ?Block{
		if($x instanceof Vector3){
			$y = $x->y;
			$z = $x->z;
			$x = $x->x;
		}
		if(isset($this->blocks["$x, $y, $z"])){
			return $this->blocks["$x, $y, $z"];
		}
		return null;
	}

	public function run(): void{
		$this->blocks = [];
		if(file_exists($this->path . "mechanics.json")){
			$redstoneData = json_decode(file_get_contents($this->path . "mechanics.json"), true);
			foreach($redstoneData as $block){
				$data = unserialize($block);
				$data->task = $this;
				$this->blocks["$data->x, $data->y, $data->z"] = $data;
			}
		}
    while($this->running){
      if(($block = $this->readMainToThread()) !== null){
				if($block->break){
					unset($this->blocks["$block->x, $block->y, $block->z"]);
				}else{
					$block->task = $this;
					$this->blocks["$block->x, $block->y, $block->z"] = $block;
				}
      }
      foreach($this->blocks as $pos => $block){
				$block->redstoneTick();
				$this->blocks[$pos] = $block;
      }
			/* Типо тик, если кто-то ивидет этот код - идите нахуй, я потом сделаю слипер, но щас мне важнее сделать рабочие механизмы, а слипер это мелочи */
      usleep(3); //TODO: make slepper (это временное решение для тестов)
    }
	}

	public function quit(): void{
		$this->synchronized(function() : void{
			$redstoneData = [];
			foreach($this->blocks as $block){
				$block->task = null;
				$redstoneData[] = serialize($block);
			}
			if(count($redstoneData) > 0){
				file_put_contents($this->path . "mechanics.json", json_encode($redstoneData));
			}
			$this->running = false;
			$this->notify();
		});
		parent::quit();
	}

	public function getThreadName(): string{
		return "{$this->name} - Redstone Calculation Task";
	}
}
