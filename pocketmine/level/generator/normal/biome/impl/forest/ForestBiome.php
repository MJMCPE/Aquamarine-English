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

namespace pocketmine\level\generator\normal\biome\impl\forest;

use pocketmine\level\generator\normal\biome\type\GrassyBiome;
use pocketmine\level\generator\normal\populator\TreePopulator;


class ForestBiome extends GrassyBiome
{

    const TYPE_NORMAL = 0;
    const TYPE_BIRCH = 1;
    const TYPE_BIRCH_TALL = 2;

    protected $type;

    public function __construct(int $type = self::TYPE_NORMAL)
    {
      parent::__construct();

        $this->type = $type;

        $trees = new TreePopulator($type === self::TYPE_NORMAL ? \pocketmine\block\Wood::OAK : \pocketmine\block\Wood::BIRCH, $type === self::TYPE_BIRCH_TALL ? true : false);
        $trees->setBaseAmount($type === self::TYPE_NORMAL ? 3 : 6);
        $this->addPopulator($trees);

        if ($type === self::TYPE_NORMAL) {
            //normal forest biomes have both oak and birch trees
            $trees = new TreePopulator(\pocketmine\block\Wood::BIRCH);
            $trees->setBaseAmount(3);
            $this->addPopulator($trees);
        }
    }

    public function getType(): int
    {
        return $this->type;
    }

    public function getName(): string
    {
        switch ($this->type) {
            case self::TYPE_BIRCH:
                return "Birch Forest";
            case self::TYPE_BIRCH_TALL:
                return "Birch Forest M";
            default:
                return "Forest";
        }
    }
}
