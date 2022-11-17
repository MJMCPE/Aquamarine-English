<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity\animal\walking;

use pocketmine\entity\animal\WalkingAnimal;
use pocketmine\entity\Entity;
use pocketmine\nbt\tag\{CompoundTag, ListTag, DoubleTag, FloatTag, IntTag};
use pocketmine\math\Vector3;
use pocketmine\level\Level;

class Villager extends WalkingAnimal{

  const NETWORK_ID = 15;

  const PROFESSION_FARMER = 0;
  const PROFESSION_LIBRARIAN = 1;
  const PROFESSION_PRIEST = 2;
  const PROFESSION_BLACKSMITH = 3;
  const PROFESSION_BUTCHER = 4;
  const PROFESSION_GENERIC = 5;

  public float $width = 0.938;
  public float $height = 2;

  public function getName() : string{
    return "Villager";
  }

  public function __construct(Level $level, CompoundTag $nbt){
    parent::__construct($level, $nbt);

    if(mt_rand(1, 32) == 1){
      $this->setBaby();
    }
  }

  public function initEntity(){
    parent::initEntity();
    $this->setMaxHealth(20);
    if(!isset($this->namedtag->Profession)){
      $this->setProfession(mt_rand(0, 5));
    }
    $this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, (int) $this->getProfession());
  }

  public function setProfession($profession){
    $this->namedtag->Profession = new IntTag("Profession", $profession);
  }

  public function getProfession(){
    return $this->namedtag["Profession"];
  }

  public function getSpeed(){
      return 1.1;
  }

  public function canDoAgr(Entity $entity, bool $force = false): bool{
    return false;
  }

  public function getDrops(){
      return [];
  }
}
