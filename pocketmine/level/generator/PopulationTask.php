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

namespace pocketmine\level\generator;

use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\level\SimpleChunkManager;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\thread\NonThreadSafeValue;
use pmmp\thread\ThreadSafeArray;
use stdClass;

class PopulationTask extends AsyncTask{

	public bool $state = true;
	public int $levelId;
	public ?ThreadSafeArray $onCompletionClosures = null;

	public ?string $chunk;
	public ?string $chunks;
	public ?string $chunk0;
	public ?string $chunk1;
	public ?string $chunk2;
	public ?string $chunk3;
	public ?string $chunk5;
	public ?string $chunk6;
	public ?string $chunk7;
	public ?string $chunk8;

	public function __construct(Level $level, Chunk $chunk){
		$this->levelId = $level->getId();
		$this->chunk = $chunk->fastSerialize();
		$chunks = [];
		foreach($level->getAdjacentChunks($chunk->getX(), $chunk->getZ()) as $i => $c){
			$this->{"chunk$i"} = $c !== null ? $c->fastSerialize() : null;
		}
	}

	public function onRun(): void{
		$manager = $this->getFromThreadStore("generation.level{$this->levelId}.manager");
		$generator = $this->getFromThreadStore("generation.level{$this->levelId}.generator");
		if(!($manager instanceof SimpleChunkManager) or !($generator instanceof Generator)){
			$this->state = false;
			return;
		}

		$chunk = Chunk::fastDeserialize($this->chunk);

		$chunks = [];
		for($i = 0; $i < 9; ++$i){
			if($i === 4){
				continue;
			}
			$xx = -1 + $i % 3;
			$zz = -1 + (int) ($i / 3);
			$ck = $this->{"chunk$i"};
			if($ck === null){
				$chunks[$i] = new Chunk($chunk->getX() + $xx, $chunk->getZ() + $zz);
			}else{
				$chunks[$i] = Chunk::fastDeserialize($ck);
			}
		}

		$manager->setChunk($chunk->getX(), $chunk->getZ(), $chunk);
		if(!$chunk->isGenerated()){
			$generator->generateChunk($chunk->getX(), $chunk->getZ());
			$chunk = $manager->getChunk($chunk->getX(), $chunk->getZ());
			$chunk->setGenerated();
		}

		foreach($chunks as $i => $c){
			$manager->setChunk($c->getX(), $c->getZ(), $c);
			if(!$c->isGenerated()){
				$generator->generateChunk($c->getX(), $c->getZ());
				$chunks[$i] = $manager->getChunk($c->getX(), $c->getZ());
				$chunks[$i]->setGenerated();

				$chunks[$i]->populateSkyLight($manager);
				$chunks[$i]->setLightPopulated();
			}
		}

		$generator->populateChunk($chunk->getX(), $chunk->getZ());
		$this->onCompletionClosures = $generator->getClosures();
		$chunk = $manager->getChunk($chunk->getX(), $chunk->getZ());
		$chunk->setPopulated();

		//$chunk->recalculateHeightMap();
		$chunk->populateSkyLight($manager);
		$chunk->setLightPopulated();

		$this->chunk = $chunk->fastSerialize();

		foreach($chunks as $i => $c){
			$this->{"chunk$i"} = $c->hasChanged() ? $c->fastSerialize() : null;
		}

		$manager->cleanChunks();
	}

	public function onCompletion(Server $server){
		$level = $server->getLevel($this->levelId);
		if($level !== null){
			if(!$this->state){
				$level->registerGenerator();
			}

			for($i = 0; $i < 9; ++$i){
				if($i === 4){
					continue;
				}
				$chunk = $this->{"chunk$i"};
				if($chunk !== null){
					$chunk = Chunk::fastDeserialize($chunk);
					$level->getChunkStorage()->generateChunkCallback($chunk->getX(), $chunk->getZ(), $this->state ? $chunk : null);
				}
			}

			$chunk = Chunk::fastDeserialize($this->chunk);
			$level->getChunkStorage()->generateChunkCallback($chunk->getX(), $chunk->getZ(), $this->state ? $chunk : null);

			if($this->onCompletionClosures !== null){
				while(($closure = $this->onCompletionClosures->shift()) !== null){
					$closure->execute([$level]);
				}
			}
		}
	}
}
