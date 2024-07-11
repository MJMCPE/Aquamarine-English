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

class UpdateInfoEntry extends LevelProviderEntry{

  public const TIME = 0;
  public const SAVE_LEVEL_DATA = 1;
  public const SPAWN = 2;
  public const SEED = 3;

  private mixed $info;
  private int $id;

  public function __construct(int $id, mixed $info = null){
    $this->id = $id;
    $this->info = $info;
  }

  public function getInfo(): mixed{
    return $this->info;
  }

  public function getId(): int{
    return $this->id;
  }

  public function execute(LevelProvider $provider): void{
    if($this->id === self::TIME){
      $provider->setTime($this->info);
    }elseif($this->id === self::SAVE_LEVEL_DATA){
      $provider->saveLevelData();
    }elseif($this->id === self::SPAWN){
      $provider->setSpawn($this->info);
    }elseif($this->id === self::SEED){
      $provider->setSeed($this->info);
    }
  }

  public function hasResult(): bool{
    return false;
  }

  public function onComplition(Level $level): void{}
}