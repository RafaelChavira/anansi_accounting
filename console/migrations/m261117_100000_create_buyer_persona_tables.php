<?php

use yii\db\Migration;

/**
 * Buyer persona y clasificación sensorial / emocional de las recetas.
 *
 * `taste_trait` es UN solo catálogo de características / gustos (Basto, Tradicional, Premium...)
 * que se usa en dos lugares: lo que busca cada buyer persona y lo que ofrece cada receta.
 * Las filas con business_id NULL son las estándar; cada negocio puede agregar las suyas.
 */
class m261117_100000_create_buyer_persona_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('taste_trait', [
            'id' => $this->primaryKey(),
            'business_id' => $this->integer()->null()->comment('NULL = estándar para todos los negocios'),
            'name' => $this->string(100)->notNull(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);
        $this->createIndex('idx-taste_trait-business_id', 'taste_trait', 'business_id');
        $this->addForeignKey('fk-taste_trait-business_id', 'taste_trait', 'business_id', 'business', 'id', 'CASCADE');

        $this->createTable('buyer_persona', [
            'id' => $this->primaryKey(),
            'business_id' => $this->integer()->notNull(),
            'name' => $this->string(150)->notNull()->comment('¿Cómo los llaman?'),
            'description' => $this->text()->null()->comment('¿Cómo son?'),
            'observations' => $this->text()->null(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);
        $this->createIndex('idx-buyer_persona-business_id', 'buyer_persona', 'business_id');
        $this->addForeignKey('fk-buyer_persona-business_id', 'buyer_persona', 'business_id', 'business', 'id', 'CASCADE');

        $this->createTable('buyer_persona_taste_trait', [
            'buyer_persona_id' => $this->integer()->notNull(),
            'taste_trait_id' => $this->integer()->notNull(),
        ]);
        $this->addPrimaryKey('pk-buyer_persona_taste_trait', 'buyer_persona_taste_trait', ['buyer_persona_id', 'taste_trait_id']);
        $this->addForeignKey('fk-bptt-buyer_persona_id', 'buyer_persona_taste_trait', 'buyer_persona_id', 'buyer_persona', 'id', 'CASCADE');
        $this->addForeignKey('fk-bptt-taste_trait_id', 'buyer_persona_taste_trait', 'taste_trait_id', 'taste_trait', 'id', 'CASCADE');

        $this->createTable('standard_recipe_taste_trait', [
            'standard_recipe_id' => $this->integer()->notNull(),
            'taste_trait_id' => $this->integer()->notNull(),
        ]);
        $this->addPrimaryKey('pk-standard_recipe_taste_trait', 'standard_recipe_taste_trait', ['standard_recipe_id', 'taste_trait_id']);
        $this->addForeignKey('fk-srtt-standard_recipe_id', 'standard_recipe_taste_trait', 'standard_recipe_id', 'standard_recipe', 'id', 'CASCADE');
        $this->addForeignKey('fk-srtt-taste_trait_id', 'standard_recipe_taste_trait', 'taste_trait_id', 'taste_trait', 'id', 'CASCADE');

        $now = time();
        foreach ([
            'Basto', 'Picante', 'Tradicional', 'Dulce', 'Vegetariano', 'Económico', 'Rápido',
            'Coloridos', 'Típicos', 'De temporada', 'Detalles', 'Orgánicos', 'Naturales', 'Premium', 'Emplatado',
        ] as $name) {
            $this->insert('taste_trait', ['business_id' => null, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function safeDown()
    {
        $this->dropTable('standard_recipe_taste_trait');
        $this->dropTable('buyer_persona_taste_trait');
        $this->dropTable('buyer_persona');
        $this->dropTable('taste_trait');
    }
}
