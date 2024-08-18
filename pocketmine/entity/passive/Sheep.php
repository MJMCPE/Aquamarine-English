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

namespace pocketmine\entity\passive;

use pocketmine\block\Wool;
use pocketmine\entity\Colorable;
use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent};
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\level\Level;
use pocketmine\nbt\tag\{CompoundTag, IntTag, ByteTag};
use pocketmine\Player;
use pocketmine\math\Vector3;
use pocketmine\level\sound\ShearSound;

class Sheep extends Passive implements Colorable {

  const NETWORK_ID = self::SHEEP;

  const DATA_COLOR_INFO = 16;

  public float $width = 0.9;
	public float $height = 1.3;

  public int $shearTicks;

  public function initEntity(){
    $this->setMaxHealth(8);
    parent::initEntity();

    if(!isset($this->namedtag["Color"])){
			$this->namedtag->Color = new ByteTag("Color", Wool::WHITE);
		}
    $this->setDataProperty(self::DATA_COLOR_INFO, self::DATA_TYPE_BYTE, $this->getColor());

    if(!isset($this->namedtag["Sheard"])){
			$this->namedtag->Sheard = new ByteTag("Sheard", 0);
		}
    $this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SHEARED, $this->isSheared());

    if(!isset($this->namedtag["ShearTicks"])){
			$this->namedtag->ShearTicks = new IntTag("ShearTicks", 20 * 60 * mt_rand(1, 4));
		}
    $this->shearTicks = (int) $this->namedtag["ShearTicks"];
  }

  public function getName(): string{
    return "Sheep";
  }

  public function onInteract(Player $player, ItemItem $item){
    if($item->getId() === ItemItem::SHEARS){
      if(!$this->isSheared()){
        $this->setSheared();
        $unbreaking = $item->getEnchantmentLevel(Enchantment::TYPE_MINING_DURABILITY);
    		if(mt_rand(1, $unbreaking + 1) !== 1){
    			return;
    		}
        $item->setDamage($item->getDamage() + 1);
        if($item->getDamage() >= $item->getMaxDurability()){
          $item = ItemItem::get(ItemItem::AIR, 0, 0);//пофиксил баг by lord
        }
				$player->getInventory()->setItemInHand($item);
      }
    }
    parent::onInteract($player, $item);
  }

  public function setSheared(bool $shear = true): void{
    if($shear and !$this->isSheared()){
      $this->namedtag->Sheard = new ByteTag("Sheard", 1);
      $this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SHEARED, true);
  		$this->getLevel()->dropItem(new Vector3($this->x, $this->y + 1, $this->z), ItemItem::get(35, $this->getColor(), mt_rand(1, 3)));
  		$this->getLevel()->addSound(new ShearSound($this));
    }elseif(!$shear and $this->isSheared()){
      $this->namedtag->Sheard = new ByteTag("Sheard", 0);
      $this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SHEARED, false);
    }
	}

  public function isSheared(): bool{
		return (bool) $this->namedtag["Sheard"];
	}

  public function getColor() : int{
 		return (int) $this->namedtag["Color"];
 	}

  public function setColor(int $color){
    $this->namedtag->Color = new ByteTag("Color", $color);
    $this->setDataProperty(self::DATA_COLOR_INFO, self::DATA_TYPE_BYTE, $color);
  }

  public function onUpdate(int $currentTick): bool{
		$hasUpdate = parent::onUpdate($currentTick);
    if($this->closed){
      return false;
    }

    if($currentTick % 10 == 0){
      if($this->isAlive() and $this->isSheared()){
  			$this->shearTicks--;
  			if($this->shearTicks <= 0){
  				$this->setSheared(false);
  				$this->shearTicks = 20 * 60 * mt_rand(1, 4);
  			}
  		}
    }

		return $hasUpdate;
	}

  public function saveNBT(): void{
    parent::saveNBT();

    $this->namedtag->ShearTicks = new IntTag("ShearTicks", $this->shearTicks);
    $this->namedtag->Color = new ByteTag("Color", $this->getColor());
    $this->namedtag->Sheard = new ByteTag("Sheard", $this->isSheared() ? 1 : 0);
  }

  public function getDrops(): array{
		$cause = $this->lastDamageCause;
		$lootingL = 0;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
			}
		}

		if($cause instanceof EntityDamageEvent and in_array($cause->getCause(), [EntityDamageEvent::CAUSE_LAVA, EntityDamageEvent::CAUSE_FIRE_TICK, EntityDamageEvent::CAUSE_FIRE])){
			$drops[] = ItemItem::get(ItemItem::COOKED_MUTTON, 0, mt_rand(1, 2 + $lootingL));
		}else{
			$drops[] = ItemItem::get(ItemItem::RAW_MUTTON, 0, mt_rand(1, 2 + $lootingL));
		}

    $drops[] = ItemItem::get(ItemItem::WOOL, $this->getColor(), mt_rand(0, 2 + $lootingL));

		return $drops;
	}

  public function getXpDropAmount(): int{
    return mt_rand(1, 3);
  }
}
