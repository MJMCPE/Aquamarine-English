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

use Closure;
use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\BatchPacket;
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
	/**
	 * @var Closure[]
	 */
	private array $closures = [];

	public function __construct(private LevelProviderThread $thread, private Level $level, string $providerClass, string $path){
		$levelId = $level->getId();
		ThreadedLevelProviderInterface::$levelIdStorage[$levelId] = $level;
		$thread->pushMainToThread(new ThreadSafeClosure(function() use ($levelId, $providerClass, $path): void{
			/** @var LevelProviderThreadHandler $this */
			$this->loadProviderForLevel($levelId, $providerClass, $path);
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
		$this->thread->pushMainToThread(new ThreadSafeClosure(function() use ($levelId): void{
			/** @var LevelProviderThreadHandler $this */
			$this->getProvider($levelId)->saveLevelData();
		}));
	}

	public function saveChunk(Chunk $chunk): void{
		$levelId = $this->level->getId();
		$chunk->setEntitiesSaved(false);
		$chunk->setTilesSaved(false);
		$chunk = $chunk->fastSerialize(true);
		$this->thread->pushMainToThread(chr(LevelProviderThreadHandler::SIGNAL_SAVE_CHUNK) . chr($levelId) . $chunk);
	}

	public function requestLoadChunk(int $x, int $z, ?Closure $executeOnChunkLoad = null, bool $prepareChunkPacket = false): void{
		if($executeOnChunkLoad !== null){
			$this->closures[Level::chunkHash($x, $z)][] = $executeOnChunkLoad;
		}

		if(isset($this->chunkLoadQueue[Level::chunkHash($x, $z)])){
			return;
		}
		
		$this->chunkLoadQueue[Level::chunkHash($x, $z)] = true;
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(chr(LevelProviderThreadHandler::SIGNAL_LOAD_CHUNK) . chr((int) $prepareChunkPacket) . ((($levelId &= 0x3FFFFF) << 42) | (($z &= 0x1FFFFF) << 21) | ($x &= 0x1FFFFF)));
	}

	public function requestEncodedChunk(int $x, int $z): void{
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(chr(LevelProviderThreadHandler::SIGNAL_GET_ENCODED_CHUNK) . ((($levelId &= 0x3FFFFF) << 42) | (($z &= 0x1FFFFF) << 21) | ($x &= 0x1FFFFF)));
	}

	public function encodeChunk(Chunk $chunk): void{

	}

	public function processStringNotification(int $id, string $data): void{
		if($id === LevelProviderThreadHandler::DATA_CHUNK){
			$chunk = Chunk::fastDeserialize($data, true);
			$this->level->setChunk($chunk->getX(), $chunk->getZ(), $chunk, false);
			$chunk->initChunk($this->level);
			$this->executeClosuresForChunk($chunk->getX(), $chunk->getZ());
			$this->removeChunkFromLoadQueue($chunk->getX(), $chunk->getZ());
		}elseif($id === LevelProviderThreadHandler::DATA_CHUNK_EMPTY){
			$x = 0;
			$z = 0;
			Level::getXZ((int) $data, $x, $z);
			$this->executeClosuresForChunk($x, $z);
			$this->removeChunkFromLoadQueue($x, $z);
		}elseif($id === LevelProviderThreadHandler::DATA_ENCODED_CHUNK){
			$index = hexdec(substr($data, -16));
			$buffer = substr($data, 0, -16);

			$x = 0;
			$z = 0;
			Level::getXZ($index, $x, $z);

			$batch = new BatchPacket;
			$batch->buffer = $buffer;
			$batch->isEncoded = true;

			$this->level->chunkRequestCallback($x, $z, $batch);
		}elseif($id === LevelProviderThreadHandler::DATA_NO_ENCODED_CHUNK){
			$index = (int) $data;
			$x = 0;
			$z = 0;
			Level::getXZ($index, $x, $z);
			if($this->level->isChunkLoaded($x, $z)){
				$this->encodeChunk($this->level->getChunk($x, $z));
			}else{
				$this->level->chunkRequestCallback($x, $z, null);
			}
		}
	}

	public function executeClosuresForChunk(int $x, int $z): void{
		if(!isset($this->closures[Level::chunkHash($x, $z)])){
			return;
		}
		foreach($this->closures[Level::chunkHash($x, $z)] as $closure){
			$closure();
		}
		unset($this->closures[Level::chunkHash($x, $z)]);
	}

	public function doGarbageCollection(): void{
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(new ThreadSafeClosure(function() use ($levelId): void{
			/** @var LevelProviderThreadHandler $this */
			$this->getProvider($levelId)->doGarbageCollection();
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
		$this->thread->pushMainToThread(new ThreadSafeClosure(function() use ($levelId): void{
			/** @var LevelProviderThreadHandler $this */
			$this->removeProvider($levelId);
		}));
	}
}
