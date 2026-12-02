<?php

declare(strict_types=1);

namespace pocketmine\level;

use pocketmine\level\format\Chunk;
use pocketmine\math\Vector3;

/**
 * Keeps a 3x3 chunk area loaded and makes sure its centre chunk is generated and populated
 * (the generator also generates the 8 neighbours). Used so a portal is only built and entered
 * once the destination terrain really exists.
 */
class PortalDestination implements ChunkLoader{

	private ?int $loaderId = null;
	private Level $level;
	private int $chunkX;
	private int $chunkZ;
	private bool $active = false;
	/** chunks kept loaded around the centre (2 = 5x5, enough to search 40x40 blocks for an existing portal) */
	private int $radius = 2;

	public function __construct(Level $level, int $chunkX, int $chunkZ){
		$this->level = $level;
		$this->chunkX = $chunkX;
		$this->chunkZ = $chunkZ;
		$this->loaderId = Level::generateChunkLoaderId($this);
	}

	public function start() : void{
		if($this->active){
			return;
		}
		$this->active = true;
		for($dx = -$this->radius; $dx <= $this->radius; ++$dx){
			for($dz = -$this->radius; $dz <= $this->radius; ++$dz){
				$this->level->registerChunkLoader($this, $this->chunkX + $dx, $this->chunkZ + $dz);
			}
		}
	}

	/** Call repeatedly: queues generation when possible and tells whether the terrain is ready. */
	public function isReady() : bool{
		// the outer ring only has to be loaded (so existing portals in it can be found), the centre 3x3 gets generated
		for($dx = -$this->radius; $dx <= $this->radius; ++$dx){
			for($dz = -$this->radius; $dz <= $this->radius; ++$dz){
				$chunk = $this->level->getChunk($this->chunkX + $dx, $this->chunkZ + $dz, false);
				if($chunk === null or !$chunk->isLoaded()){
					$allLoaded = false;
				}
			}
		}
		$generated = $this->level->populateChunk($this->chunkX, $this->chunkZ, true);
		return $generated and !isset($allLoaded);
	}

	public function release() : void{
		if(!$this->active){
			return;
		}
		$this->active = false;
		for($dx = -$this->radius; $dx <= $this->radius; ++$dx){
			for($dz = -$this->radius; $dz <= $this->radius; ++$dz){
				$this->level->unregisterChunkLoader($this, $this->chunkX + $dx, $this->chunkZ + $dz);
			}
		}
	}

	public function getLoaderId(){
		return $this->loaderId;
	}

	public function isLoaderActive(){
		return $this->active;
	}

	public function getPosition(){
		return new Position(($this->chunkX << 4) + 8, 64, ($this->chunkZ << 4) + 8, $this->level);
	}

	public function getX(){
		return $this->chunkX;
	}

	public function getZ(){
		return $this->chunkZ;
	}

	public function getLevel(){
		return $this->level;
	}

	public function onChunkChanged(Chunk $chunk){
	}

	public function onChunkLoaded(Chunk $chunk){
	}

	public function onChunkUnloaded(Chunk $chunk){
	}

	public function onChunkPopulated(Chunk $chunk){
	}

	public function onBlockChanged(Vector3 $block){
	}
}
