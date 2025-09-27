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
	private array $chunkGenerationQueue = [];
	/**
	 * @var Closure[]
	 */
	private array $executeOnChunkLoad = [];
	/**
	 * @var Closure[]
	 */
	//private array $executeOnChunkLoad = [];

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
		$chunk->setEntitiesSaved(false); //TODO: check if entities or tiles have changed
		$chunk->setTilesSaved(false);
		$chunk = $chunk->fastSerialize(true);
		$this->thread->pushMainToThread(chr(LevelProviderThreadHandler::SIGNAL_SAVE_CHUNK) . chr($levelId) . $chunk);
	}

	public function requestLoadChunk(int $x, int $z, ?Closure $executeOnChunkLoad = null, bool $prepareChunkPacket = true): void{
		if($executeOnChunkLoad !== null){
			$this->executeOnChunkLoad[Level::chunkHash($x, $z)][] = $executeOnChunkLoad;
		}

		if(isset($this->chunkLoadQueue[Level::chunkHash($x, $z)])){
			return;
		}
		
		$this->chunkLoadQueue[Level::chunkHash($x, $z)] = true;
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(chr(LevelProviderThreadHandler::SIGNAL_LOAD_CHUNK) . chr((int) $prepareChunkPacket) . ((($levelId &= 0x3FFFFF) << 42) | (($z &= 0x1FFFFF) << 21) | ($x &= 0x1FFFFF)));
	}

	public function requestChunkEncode(Chunk $chunk): void{
		$levelId = $this->level->getId();
		$chunk->setEntitiesSaved(false); //TODO: check if entities or tiles have changed
		$chunk->setTilesSaved(false);
		$chunk = $chunk->fastSerialize(true);
		$this->thread->pushMainToThread(chr(LevelProviderThreadHandler::SIGNAL_ENCODE_CHUNK) . chr($levelId) . $chunk);
	}

	public function generateChunkIfDoesntExist(int $x, int $z): void{
		if(isset($this->chunkGenerationQueue[Level::chunkHash($x, $z)])){
			return;
		}
		
		$this->chunkGenerationQueue[Level::chunkHash($x, $z)] = true;
		$levelId = $this->level->getId();
		$this->thread->pushMainToThread(chr(LevelProviderThreadHandler::SIGNAL_GENERATE_CHUNK) . chr($levelId) . ((($levelId &= 0x3FFFFF) << 42) | (($z &= 0x1FFFFF) << 21) | ($x &= 0x1FFFFF)));
	}

	public function processStringNotification(int $id, string $data): void{
		if($id === LevelProviderThreadHandler::DATA_CHUNK){
			$chunk = Chunk::fastDeserialize($data, true);
			$chunk->setLoaded(true);
			$this->level->setChunk($chunk->getX(), $chunk->getZ(), $chunk, false);
			$chunk->initChunk($this->level);
			$this->executeexecuteOnChunkLoadForChunk($chunk->getX(), $chunk->getZ());
			$this->removeChunkFromLoadQueue($chunk->getX(), $chunk->getZ());
		}elseif($id === LevelProviderThreadHandler::DATA_CHUNK_EMPTY){
			Level::getXZ((int) $data, $x, $z);
			if(($chunk = $this->level->getChunk($x, $z)) !== null){
				$chunk->setLoaded(true);
			}
			$this->executeexecuteOnChunkLoadForChunk($x, $z);
			$this->removeChunkFromLoadQueue($x, $z);
		}elseif($id === LevelProviderThreadHandler::DATA_ENCODED_CHUNK){
			$index = unpack("J", substr($data, 0, 8))[1];
			$buffer = substr($data, 8);

			$batch = new BatchPacket;
			$batch->buffer = $buffer;
			$batch->isEncoded = true;

			$this->level->addChunkCache($index, $batch);
		}
	}

	public function executeexecuteOnChunkLoadForChunk(int $x, int $z): void{
		if(!isset($this->executeOnChunkLoad[Level::chunkHash($x, $z)])){
			return;
		}
		foreach($this->executeOnChunkLoad[Level::chunkHash($x, $z)] as $closure){
			$closure();
		}
		unset($this->executeOnChunkLoad[Level::chunkHash($x, $z)]);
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
