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

use pocketmine\math\Vector3;
use pocketmine\Server;
use pocketmine\thread\ThreadSafeClosure;

/**
 * This class is used to retrieve and update level provider information from the level provider thread.
 */
class ThreadedLevelProviderInfo{

	private string $name;
	private string $providerName;
	private string $path;
	private int $worldHeight;
	private string $generator;
	private int $time;
	private array $generatorOptions;
	private Vector3 $spawn;
	private int $seed;

	private bool $initialized = false;
	
	public function __construct(private ThreadedLevelProviderInterface $threadedLevelProviderInterface){}

	public function syncProviderInfoData(): void{
		$this->updateDataFromThread();
		while(!$this->initialized){
			// Wait for the data to be updated from the thread
			Server::getInstance()->getTickSleeper()->sleepUntil(microtime(true) + 1 / 1000000); // Sleep for 1 millisecond to avoid busy waiting
		}
	}

	public function updateDataFromThread(): void{
		$levelId = $this->threadedLevelProviderInterface->getLevel()->getId();
		$this->threadedLevelProviderInterface->getLevel()->getServer()->getLevelProviderThread()->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId): void{
			$name = $levelProviderStorage->getProvider($levelId)->getName();
			$providerName = $levelProviderStorage->getProvider($levelId)->getProviderName();
			$path = $levelProviderStorage->getProvider($levelId)->getPath();
			$worldHeight = $levelProviderStorage->getProvider($levelId)->getWorldHeight();
			$generator = $levelProviderStorage->getProvider($levelId)->getGenerator();
			$time = $levelProviderStorage->getProvider($levelId)->getTime();
			$generatorOptions = igbinary_serialize($levelProviderStorage->getProvider($levelId)->getGeneratorOptions());
			$spawn = igbinary_serialize($levelProviderStorage->getProvider($levelId)->getSpawn());
			$seed = $levelProviderStorage->getProvider($levelId)->getSeed();

			$levelProviderStorage->getThread()->pushThreadToMain(new ThreadSafeClosure(function(Server $server) use ($levelId, $name, $providerName, $path, $worldHeight, $generator, $time, $generatorOptions, $spawn, $seed): void{
				$level = ThreadedLevelProviderInterface::$levelIdStorage[$levelId];
				$level->getProviderInfo()->setName($name);
				$level->getProviderInfo()->setProviderName($providerName);
				$level->getProviderInfo()->setPath($path);
				$level->getProviderInfo()->setWorldHeight($worldHeight);
				$level->getProviderInfo()->setGenerator($generator);
				$level->getProviderInfo()->setTime($time, false);
				$level->getProviderInfo()->setGeneratorOptions(igbinary_unserialize($generatorOptions));
				$level->getProviderInfo()->setSpawn(igbinary_unserialize($spawn), false);
				$level->getProviderInfo()->setSeed($seed, false);
				$level->getProviderInfo()->setInitialized(true);
			}));
		}));
	}

	public function saveDataToThread(): void{
		$levelId = $this->threadedLevelProviderInterface->getLevel()->getId();
		$time = $this->time;
		$spawn = igbinary_serialize($this->spawn);
		$seed = $this->seed;
		$this->threadedLevelProviderInterface->getLevel()->getServer()->getLevelProviderThread()->pushMainToThread(new ThreadSafeClosure(function(ThreadedLevelProviderStorage $levelProviderStorage) use ($levelId, $time, $spawn, $seed): void{
			$levelProviderStorage->getProvider($levelId)->setTime($time);
			$levelProviderStorage->getProvider($levelId)->setSpawn(igbinary_unserialize($spawn));
			$levelProviderStorage->getProvider($levelId)->setSeed($seed);
		}));
	}

	public function getName(): string{
		return $this->name;
	}

	public function getProviderName(): string{
		return $this->providerName;
	}

	public function getPath(): string{
		return $this->path;
	}

	public function getWorldHeight(): int{
		return $this->worldHeight;
	}

	public function getGenerator(): string{
		return $this->generator;
	}

	public function getTime(): int{
		return $this->time;
	}

	public function getGeneratorOptions(): array{
		return $this->generatorOptions;
	}

	public function getSpawn(): Vector3{
		return $this->spawn;
	}

	public function getSeed(): ?int{
		return $this->seed;
	}

	public function isInitialized(): bool{
		return $this->initialized;
	}

	public function setName(string $name): void{
		$this->name = $name;
	}

	public function setProviderName(string $providerName): void{
		$this->providerName = $providerName;
	}

	public function setPath(string $path): void{
		$this->path = $path;
	}

	public function setWorldHeight(int $worldHeight): void{
		$this->worldHeight = $worldHeight;
	}

	public function setGenerator(string $generator): void{
		$this->generator = $generator;
	}

	public function setTime(int $time, bool $sync = true): void{
		$this->time = $time;
		if($sync){
			$this->saveDataToThread();
		}
	}

	public function setGeneratorOptions(array $generatorOptions): void{
		$this->generatorOptions = $generatorOptions;
	}

	public function setSpawn(Vector3 $spawn, bool $sync = true): void{
		$this->spawn = $spawn;
		if($sync){
			$this->saveDataToThread();
		}
	}

	public function setSeed(int $seed, bool $sync = true): void{
		$this->seed = $seed;
		if($sync){
			$this->saveDataToThread();
		}
	}

	public function setInitialized(bool $initialized): void{
		$this->initialized = $initialized;
	}
}
