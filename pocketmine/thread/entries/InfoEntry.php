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

namespace pocketmine\thread\entries;

use pocketmine\level\format\io\LevelProvider;
use pocketmine\level\Level;

class InfoEntry extends LevelProviderEntry{

  public const GET_NAME = 0;
  public const GET_WORLD_HEIGHT = 1;
  public const GET_GENERATOR = 2;
  public const GET_TIME = 3;
  public const GET_GENERATOR_OPTIONS = 4;
  public const GET_SPAWN = 5;
  public const GET_SEED = 6;

  private mixed $info;
  private int $id;

  public function __construct(int $id){
    $this->id = $id;
  }

  public function getInfo(): mixed{
    return $this->info;
  }

  public function getId(): int{
    return $this->id;
  }

  public function execute(LevelProvider $provider): void{
    if($this->id === self::GET_NAME){
      $this->info = $provider->getName();
    }elseif($this->id === self::GET_WORLD_HEIGHT){
      $this->info = $provider->getWorldHeight();
    }elseif($this->id === self::GET_GENERATOR){
      $this->info = $provider->getGenerator();
    }elseif($this->id === self::GET_TIME){
      $this->info = $provider->getTime();
    }elseif($this->id === self::GET_GENERATOR_OPTIONS){
      $this->info = $provider->getGeneratorOptions();
    }elseif($this->id === self::GET_SPAWN){
      $this->info = $provider->getSpawn();
    }elseif($this->id === self::GET_SEED){
      $this->info = $provider->getSeed();
    }
  }

  public function hasResult(): bool{
    return true;
  }

  public function onComplition(Level $level): void{}
}