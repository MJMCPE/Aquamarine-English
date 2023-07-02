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

namespace pocketmine\level;

use pocketmine\block\Block;
use pocketmine\level\generator\biome\Biome;
use pocketmine\level\generator\Generator;
use pocketmine\level\Level;
use pocketmine\level\SimpleChunkManager;
use pocketmine\utils\Random;
use pocketmine\Thread;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\level\format\Chunk;
use Threaded;
use ClassLoader;
use stdClass;
use ThreadedLogger;

class ChunkGenerator{

	private const TPS = 100;
	private const TIME_PER_TICK = 1 / self::TPS;

	public ChunkGenerationThread $thread;
	public SimpleChunkManager $manager;
	public Generator $generator;

	public function __construct(ChunkGenerationThread $thread, int $seed, int $waterHeight, int $worldHeight, string $settings, string $generatorClass){
		Block::init();
		Biome::init();
		$this->thread = $thread;
		$this->manager = new SimpleChunkManager($seed, $waterHeight, $worldHeight);
		$this->generator = new $generatorClass(unserialize($settings));
		$this->generator->init($this->manager, new Random($this->manager->getSeed()));

		$this->tick();
	}

	public function tick(){
		while($this->thread->running){
			$start = microtime(true);

			while(($data = $this->thread->readMainToThread()) !== null){
				$chunk = Chunk::fastDeserialize($data->chunk);

				$chunks = [];
				for($i = 0; $i < 9; ++$i){
					if($i === 4){
						continue;
					}
					$xx = -1 + $i % 3;
					$zz = -1 + (int) ($i / 3);
					$ck = $data->chunks[$i];
					if($ck === null){
						$chunks[$i] = new Chunk($chunk->getX() + $xx, $chunk->getZ() + $zz);
					}else{
						$chunks[$i] = Chunk::fastDeserialize($ck);
					}
				}

				$this->manager->setChunk($chunk->getX(), $chunk->getZ(), $chunk);
				if(!$chunk->isGenerated()){
					$this->generator->generateChunk($chunk->getX(), $chunk->getZ());
					$chunk = $this->manager->getChunk($chunk->getX(), $chunk->getZ());
					$chunk->setGenerated();
				}

				foreach($chunks as $i => $c){
					$this->manager->setChunk($c->getX(), $c->getZ(), $c);
					if(!$c->isGenerated()){
						$this->generator->generateChunk($c->getX(), $c->getZ());
						$chunks[$i] = $this->manager->getChunk($c->getX(), $c->getZ());
						$chunks[$i]->setGenerated();
					}
				}

				$this->generator->populateChunk($chunk->getX(), $chunk->getZ());
				$onCompletionClosures = $this->generator->getClosures();
				$chunk = $this->manager->getChunk($chunk->getX(), $chunk->getZ());
				$chunk->setPopulated();

				$chunk->recalculateHeightMap();
				$chunk->populateSkyLight();
				$chunk->setLightPopulated();

				foreach($chunks as $i => $c){
					$chunks[$i] = $c->hasChanged() ? $c : null;
				}
				$chunks[] = $chunk;

				$this->manager->cleanChunks();

				$generated = new stdClass;
				$generated->chunks = $chunks;
				$generated->onCompletionClosures = $onCompletionClosures;
				$this->thread->pushThreadToMain($generated);
			}

			$time = microtime(true) - $start;
			if($time < self::TIME_PER_TICK){
				@time_sleep_until(microtime(true) + self::TIME_PER_TICK - $time);
			}
		}
	}
}
