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

declare(strict_types=1);

namespace pocketmine\level\format\io;

use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\Server;
use pocketmine\thread\LevelProviderThread;
use pocketmine\thread\ThreadSafeClosure;

/**
 * This class provides an interface for simplified interaction with threaded level provider.
 */
class ThreadedLevelProviderInterface{

	/**
	 * @var Level[]
	 */
	public static array $levelIdStorage = [];

	private ThreadedLevelProviderInfo $providerInfo;
	private array $chunkLoadQueue = [];

	public function __construct(private LevelProviderThread $thread, private Level $level, string $providerClass, string $path){
		$levelId = $level->getId();
		ThreadedLevelProviderInterface::$levelIdStorage[$levelId] = $level;
		$thread->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId, $providerClass, $path): void{
			$levelProviderStorage->loadProviderForLevel($levelId, $providerClass, $path);
		}));
		$this->providerInfo = new ThreadedLevelProviderInfo($this);
	}

	public function getLevel(): Level{
		return $this->level;
	}

	public function getProviderInfo(): ThreadedLevelProviderInfo{
		return $this->providerInfo;
	}

	public function saveLevelData(): void{
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId): void{
			$levelProviderStorage->getProvider($levelId)->saveLevelData();
		}));
	}

	public function saveChunk(Chunk $chunk): void{
		$levelId = $this->level->getId();
		$chunk->nbtSaved = false;
		$chunk = $chunk->fastSerialize(true);
		$this->thread->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId, $chunk): void{
			$chunk = Chunk::fastDeserialize($chunk, true);
			$chunk->nbtSaved = true;
			$levelProviderStorage->getProvider($levelId)->saveChunk($chunk);
		}));
	}

	public function requestLoadChunk(int $x, int $z): void{
		$this->chunkLoadQueue[Level::chunkHash($x, $z)] = true;
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId, $x, $z): void{
			$chunk = $levelProviderStorage->getProvider($levelId)->loadChunk($x, $z);
			if($chunk !== null){
				$chunk->nbtSaved = true;
				$chunk = $chunk->fastSerialize(true);
			}
			$levelProviderStorage->getThread()->pushThreadToMain(new ThreadSafeClosure(function(Server $server) use ($levelId, $chunk, $x, $z): void{
				$level = ThreadedLevelProviderInterface::$levelIdStorage[$levelId];
				if($level->isClosed()){
					return;
				}
				if($chunk !== null){
					$chunk = Chunk::fastDeserialize($chunk, true);
					$level->setChunk($x, $z, $chunk, false);
					$chunk->initChunk($level);
				}
				$level->getThreadedProvider()->removeChunkFromLoadQueue($x, $z);
			}));
		}));
	}

	public function doGarbageCollection(): void{
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId): void{
			$levelProviderStorage->getProvider($levelId)->doGarbageCollection();
		}));
	}

	public function isChunkInLoadQueue(int $x, int $z): bool{
		return isset($this->chunkLoadQueue[Level::chunkHash($x, $z)]);
	}

	public function removeChunkFromLoadQueue(int $x, int $z): void{
		unset($this->chunkLoadQueue[Level::chunkHash($x, $z)]);
	}

	public function close(): void{
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId): void{
			$levelProviderStorage->removeProvider($levelId);
		}));
	}
}
