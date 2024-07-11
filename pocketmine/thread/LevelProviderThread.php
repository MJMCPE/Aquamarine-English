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

use pmmp\thread\ThreadSafeArray;
use pocketmine\block\Block;
use pocketmine\level\format\Chunk;
use pocketmine\level\format\io\LevelProviderStorage;
use pocketmine\math\Vector3;
use pocketmine\Server;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\thread\entries\LevelProviderEntry;
use pocketmine\thread\entries\InfoEntry;
use pocketmine\thread\entries\SaveChunkEntry;
use pocketmine\thread\entries\UpdateInfoEntry;
use ThreadedLogger;

class LevelProviderThread extends Thread{

	private const PROVIDER_TPS = 100;
	public const PROVIDER_TIME_PER_TICK = 1 / self::PROVIDER_TPS;

	public bool $running = true;
	private static LevelProviderThread $instance;

	private ThreadSafeArray $externalQueue;
	private ThreadSafeArray $internalQueue;

	private ThreadedLogger $logger;

	private SleeperNotifier $mainThreadNotifier;

	private string $provider;
	private string $path;
	public float $averageTPS = 0;
	private int $levelId;
	private ?string $name = null;
	private ?int $worldHeight = null;
  private ?string $generator = null;
  private ?int $time = null;
  private ?string $generatorOptions = null;
  private ?string $spawn = null;
  private $seed = null;

	public function __construct(SleeperNotifier $sleeper, ThreadedLogger $logger, string $provider, string $path, int $levelId){
		$this->externalQueue = new ThreadSafeArray;
		$this->internalQueue = new ThreadSafeArray;
		$this->logger = $logger;
		$this->mainThreadNotifier = $sleeper;
		$this->provider = $provider;
		$this->path = $path;
    $this->levelId = $levelId;
	}

	public function onRun(): void{
    gc_enable();
    register_shutdown_function([$this, "shutdownHandler"]);
    Block::init();
    self::$instance = $this;
		new LevelProviderStorage($this->provider, $this->path, $this->levelId, $this);
	}

  public static function getInstance(): LevelProviderThread{
    return self::$instance;
  }
  
  public function getTicksPerSecondAverage(): float{
		return $this->averageTPS;
	}

  public function getName(): string{
    if($this->name === null){
      $this->pushMainToThread(new InfoEntry(InfoEntry::GET_NAME));
      $this->handleInfoEntry();
    }
    return $this->name;
  }

  public function getWorldHeight(): int{
    if($this->worldHeight === null){
      $this->pushMainToThread(new InfoEntry(InfoEntry::GET_WORLD_HEIGHT));
      $this->handleInfoEntry();
    }
    return $this->worldHeight;
  }

  public function getGenerator(): string{
    if($this->generator === null){
      $this->pushMainToThread(new InfoEntry(InfoEntry::GET_GENERATOR));
      $this->handleInfoEntry();
    }
    return $this->generator;
  }

  public function getTime(): int{
    if($this->time === null){
      $this->pushMainToThread(new InfoEntry(InfoEntry::GET_TIME));
      $this->handleInfoEntry();
    }
    return $this->time;
  }

  public function getGeneratorOptions(): array{
    if($this->generatorOptions === null){
      $this->pushMainToThread(new InfoEntry(InfoEntry::GET_GENERATOR_OPTIONS));
      $this->handleInfoEntry();
    }
    return unserialize($this->generatorOptions);
  }

  public function getSpawn(): Vector3{
    if($this->spawn === null){
      $this->pushMainToThread(new InfoEntry(InfoEntry::GET_SPAWN));
      $this->handleInfoEntry();
    }
    return unserialize($this->spawn);
  }

  public function getSeed(){
    if($this->seed === null){
      $this->pushMainToThread(new InfoEntry(InfoEntry::GET_SEED));
      $this->handleInfoEntry();
    }
    return $this->seed;
  }

  public function setTime(int $time): void{
    $this->pushMainToThread(new UpdateInfoEntry(UpdateInfoEntry::TIME, $time));
  }

  public function setSpawn(Vector3 $spawn): void{
    $this->pushMainToThread(new UpdateInfoEntry(UpdateInfoEntry::SPAWN, $spawn));
  }
  
  public function setSeed(int $seed): void{
    $this->pushMainToThread(new UpdateInfoEntry(UpdateInfoEntry::SEED, $seed));
  }

  public function saveLevelData() : void{
    $this->pushMainToThread(new UpdateInfoEntry(UpdateInfoEntry::SAVE_LEVEL_DATA));
  }

  public function saveChunk(Chunk|array $chunks): void{
    $this->pushMainToThread(new SaveChunkEntry($chunks));
  }

  public function close(): void{
    $this->quit();
  }

  public function handleInfoEntry(): void{
    while(true){
      $entry = $this->readThreadToMain();
      if($entry === null){
        continue;
      }
      if($entry instanceof InfoEntry){
        if($entry->getId() === InfoEntry::GET_NAME){
          $this->name = $entry->getInfo();
        }elseif($entry->getId() === InfoEntry::GET_WORLD_HEIGHT){
          $this->worldHeight = $entry->getInfo();
        }elseif($entry->getId() === InfoEntry::GET_GENERATOR){
          $this->generator = $entry->getInfo();
        }elseif($entry->getId() === InfoEntry::GET_TIME){
          $this->time = $entry->getInfo();
        }elseif($entry->getId() === InfoEntry::GET_GENERATOR_OPTIONS){
          $this->generatorOptions = serialize($entry->getInfo());
        }elseif($entry->getId() === InfoEntry::GET_SPAWN){
          $this->spawn = serialize($entry->getInfo());
        }elseif($entry->getId() === InfoEntry::GET_SEED){
          $this->seed = $entry->getInfo();
        }
        break;
      }else{
        $entry->onComplition(Server::getInstance()->getLevel($this->levelId));
      }
    }
  }

	public function shutdownHandler(): void{
		if($this->running){
			$error = error_get_last();
			if($error !== null){
				$this->logger->emergency("Fatal error: " . $error["message"] . " in " . $error["file"] . " on line " . $error["line"]);
			}else{
				$this->logger->emergency("LevelProvider shutdown unexpectedly");
			}
		}
	}

	public function getLogger(): ThreadedLogger{
		return $this->logger;
	}

	public function pushMainToThread(LevelProviderEntry $data){
		$this->internalQueue[] = new NonThreadSafeValue($data);
	}

	public function pushThreadToMain(LevelProviderEntry $data){
		$this->externalQueue[] = new NonThreadSafeValue($data);
		$this->mainThreadNotifier->wakeupSleeper();
	}

	public function readMainToThread(): ?LevelProviderEntry{
		$data = $this->internalQueue->shift();
		if($data === null){
			return null;
		}
		return $data->deserialize();
	}

	public function readThreadToMain(): ?LevelProviderEntry{
		$data = $this->externalQueue->shift();
		if($data === null){
			return null;
		}
		return $data->deserialize();
	}

	public function quit(): void{
		$this->synchronized(function() : void{
			$this->running = false;
			$this->notify();
		});
		parent::quit();
	}

	public function getThreadName(): string{
		return "LevelProvider";
	}
}