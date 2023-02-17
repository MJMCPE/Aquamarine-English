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

namespace pocketmine\inventory\entity;

use pocketmine\entity\passive\Villager;
use pocketmine\nbt\NBT;
use pocketmine\item\Item;
use pocketmine\inventory\ContainerInventory;
use pocketmine\inventory\InventoryType;
use pocketmine\network\mcpe\protocol\UpdateTradePacket;
use pocketmine\Player;
use pocketmine\utils\MainLogger;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;

class VillagerTradeInventory extends ContainerInventory{

  /** @var Villager */
  protected $holder;

  public function __construct(Villager $holder){
    //parent::__construct($holder, InventoryType::get(InventoryType::TRADING));
    $this->holder = $holder;
  }

  public function getName(): string{
    return $this->holder->getName();
  }

  public function getDefaultSize(): int{
    return 2;
  }

  public function getHolder() : Villager{
    return $this->holder;
  }

  public function onOpen(Player $who){
    $offers = $this->holder->getOffers();
    if(empty($offers->Recipes)){
      $this->onClose($who);
      return;
    }

		$nbt = new NBT;
		$nbt->setData($offers);

    $pk = new UpdateTradePacket();
    $pk->windowId = $who->getWindowId($this);
    $pk->varint1 = 0;
    $pk->varint2 = 0;
    $pk->isWilling = true;
    $pk->traderEid = $this->getHolder()->getId();
    $pk->playerEid = $who->getId();
    $pk->displayName = $this->getName();
    $pk->offers = $nbt->write(true);

    $who->dataPacket($pk);
  }

  public function onClose(Player $who){
    /*foreach ($this->getContents() as $slot => $content) {
      if($who->getInventory()->canAddItem($content)){
        $who->getInventory()->addItem($content);
      }else{
        $who->dropItem($content);
      }
      $this->clear($slot);
    }*/

    //parent::close($who);
  }
}
