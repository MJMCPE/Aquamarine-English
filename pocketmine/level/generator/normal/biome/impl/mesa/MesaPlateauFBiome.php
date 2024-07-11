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

namespace pocketmine\level\generator\normal\biome\impl\mesa;

use pocketmine\level\generator\normal\populator\TreePopulator;
use pocketmine\block\Block;


class MesaPlateauFBiome extends MesaPlateauBiome
{

    public function __construct()
    {
        parent::__construct();

        $tree = new TreePopulator(\pocketmine\block\Wood::OAK);
        $tree->setBaseAmount(2);
        $tree->setRandomAmount(1);
        $this->addPopulator($tree);
    }

    public function getCoverBlock(int $y): int
    {
        return Block::GRASS;
    }

    public function getName(): string
    {
        return "Mesa Plateau F";
    }

}
