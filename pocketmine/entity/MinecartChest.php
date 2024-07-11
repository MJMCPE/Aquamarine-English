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

namespace pocketmine\entity;

use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\inventory\entity\MinecartChestInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\level\Level;
use pocketmine\nbt\tag\{ListTag, CompoundTag, IntTag, StringTag};
use pocketmine\Player;
use pocketmine\item\Item as ItemItem;
use pocketmine\block\Block;
use pocketmine\tile\Tile;

class MinecartChest extends Minecart implements InventoryHolder{
	const NETWORK_ID = 98;

	public ?MinecartChestInventory $inventory = null;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		//$this->inventory = new MinecartChestInventory($this);

		/*if(!isset($this->namedtag->Items) or !($this->namedtag->Items instanceof ListTag)){
			$this->namedtag->Items = new ListTag("Items", []);
			$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		}*/

    if(isset($this->namedtag->Items) and $this->namedtag->Items instanceof ListTag){
      $pos = $this->floor();
      $level->setBlock($pos, Block::get(Block::CHEST));
      $chest = Tile::createTile(Tile::CHEST, $level, new CompoundTag("", [
        new StringTag("id", Tile::CHEST),
        new IntTag("x", $pos->x),
        new IntTag("y", $pos->y),
        new IntTag("z", $pos->z)
      ]));

      for($i = 0; $i < $this->getSize(); ++$i){
        $chest->getInventory()->setItem($i, $this->getItem($i));
      }
      $this->close();
    }
	}

	public function getSize(){
		return 27;
	}

	public function close(){
		parent::close();
		/*if(!$this->closed){
			$this->inventory->removeAllViewers(true);
			$this->inventory = null;
			parent::close();
		}*/
	}

	public function saveNBT(){
		parent::saveNBT();
		/*$this->namedtag->Items = new ListTag("Items", []);
		$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		for($index = 0; $index < $this->getSize(); ++$index){
			$this->setItem($index, $this->inventory->getItem($index));
		}*/
	}

	public function getInventory(): MinecartChestInventory{
		return $this->inventory;
	}

	public function getName() : string{
		return "Minecart Chest";
	}

	public function getType(): int{
		return self::TYPE_CHEST;
	}

	public function getDrops(){
		return [
			ItemItem::get(ItemItem::MINECART, 0, 1),
			ItemItem::get(Block::CHEST, 0, 1),
		];
	}

	public function onInteract(Player $player, ItemItem $item){
		//$player->addWindow($this->getInventory());
		parent::onInteract($player, $item);
	}

	protected function getSlotIndex($index){
		foreach($this->namedtag->Items as $i => $slot){
			if((int) $slot["Slot"] === (int) $index){
				return (int) $i;
			}
		}

		return -1;
	}

	public function getItem($index){
		$i = $this->getSlotIndex($index);
		if($i < 0){
			return ItemItem::get(ItemItem::AIR, 0, 0);
		}else{
			return ItemItem::nbtDeserialize($this->namedtag->Items[$i]);
		}
	}

	public function setItem($index, ItemItem $item){
		$i = $this->getSlotIndex($index);

    if($item->isNull()){
			if($i >= 0){
				unset($this->namedtag->Items[$i]);
			}
		}elseif($i < 0){
			for($i = 0; $i <= $this->getSize(); ++$i){
				if(!isset($this->namedtag->Items[$i])){
					break;
				}
			}
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}else{
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}

		return true;
	}


	/**
	 * @param Player $player
	 */
	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = MinecartChest::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->yaw = 0;
		$pk->pitch = 0;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		Entity::spawnTo($player);
	}
}
