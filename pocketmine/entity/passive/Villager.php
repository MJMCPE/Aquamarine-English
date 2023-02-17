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
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\passive;

use pocketmine\entity\Ageable;
use pocketmine\entity\Creature;
use pocketmine\inventory\entity\VillagerTradeInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\item\Item;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\Player;

class Villager extends Passive implements Ageable, InventoryHolder {

	const NETWORK_ID = self::VILLAGER;

  const PROFESSION_FARMER = 0;
  const PROFESSION_LIBRARIAN = 1;
  const PROFESSION_PRIEST = 2;
  const PROFESSION_BLACKSMITH = 3;
  const PROFESSION_BUTCHER = 4;
	const PROFESSION_GENERIC = 5;

	public float $width = 0.6;
	public float $height = 1.8;

	public ?VillagerTradeInventory $inventory = null;

  public function initEntity(){
		parent::initEntity();

		if(!isset($this->namedtag->Profession)){
			$profession = mt_rand(0, 4);
		}else{
			$profession = (int) $this->namedtag["Profession"];
		}

    if($profession > 4 or $profession < 0){
      $profession = self::PROFESSION_FARMER;
    }
    $this->setProfession($profession);

		if(!isset($this->namedtag->Offers)){
      $this->namedtag->Offers = new CompoundTag("Offers", [
				new ListTag("Recipes", [])
			]);
    }

    $this->addTradeItems(0, 7, Item::get(Item::DIAMOND, 0, 5), Item::get(Item::BOOK), Item::get(Item::BEACON));
	}

	public function isBaby(){
		return (int) $this->namedtag["isBaby"] > 0;
	}

	public function saveNBT(){
    parent::saveNBT();
		$this->namedtag->Profession = new IntTag("Profession", $this->getProfession());
  }

	public function getName() : string{
    static $names = [
      self::PROFESSION_FARMER => "Farmer",
      self::PROFESSION_LIBRARIAN => "Librarian",
      self::PROFESSION_PRIEST => "Priest",
      self::PROFESSION_BLACKSMITH => "Blacksmith",
      self::PROFESSION_BUTCHER => "Butcher"
    ];
		return $names[$this->getProfession()];
	}

  public function setProfession(int $profession){
    $this->namedtag->Profession = new IntTag("Profession", $profession);
		$this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, $profession);
  }

  public function getProfession() : int{
    return (int) $this->namedtag["Profession"];
  }

  public function getXpDropAmount(): int{
    return 0;
  }

  public function onInteract(Player $player, Item $item): void{
		if($this->getInventory() === null){
			$this->inventory = new VillagerTradeInventory($this);
		}
    $player->addWindow($this->getInventory());
  }

  public function addTradeItems(int $rewardExp, int $maxUses, Item $buyA, Item $sell, Item $buyB = null){
		if($buyB === null){
			$tradeItem = new CompoundTag("", [
	      $buyA->nbtSerialize(-1, "buyA"),
	      new IntTag("maxUses", $maxUses),
	      new ByteTag("rewardExp", $rewardExp),
	      $sell->nbtSerialize(-1, "sell"),
	      new IntTag("uses", 0),
	    ]);
		}else{
			$tradeItem = new CompoundTag("", [
	      $buyA->nbtSerialize(-1, "buyA"),
	      new IntTag("maxUses", $maxUses),
	      new ByteTag("rewardExp", $rewardExp),
	      $sell->nbtSerialize(-1, "sell"),
	      new IntTag("uses", 0),
	    ]);
		}

    $recipes = $this->getOffers()->Recipes;
		$recipes[count($recipes) + 1] = $tradeItem;
    $this->namedtag->Offers = new CompoundTag("", [
			$recipes
		]);
  }

  public function getOffers(): CompoundTag{
    return $this->namedtag->Offers;
  }

  public function getInventory(): ?VillagerTradeInventory{
    return $this->inventory;
  }
}
