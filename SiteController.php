<?php
{


public function actionCrearReceta()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('Recipe', []);

            $recipe = new \app\models\Recipe();
            $recipe->user_id      = Yii::$app->user->id;
            $recipe->titulo       = $post['titulo']       ?? '';
            $recipe->descripcion  = $post['descripcion']  ?? '';
            $recipe->utensilios   = $post['utensilios']   ?? '';
            $recipe->receta_texto = $post['receta_texto'] ?? '';
            $recipe->is_published = 0;
            $recipe->is_deleted   = 0;

            $config     = Yii::$app->params['cloudinary'];
            $cloudinary = new \Cloudinary\Cloudinary([
                'cloud' => [
                    'cloud_name' => trim($config['cloud_name']),
                    'api_key'    => $config['api_key'],
                    'api_secret' => $config['api_secret'],
                ],
            ]);

            // Imagen portada (se sube desde el form normal)
            $portada = UploadedFile::getInstanceByName('Recipe[portada]');
            if ($portada) {
                $upload = $cloudinary->uploadApi()->upload(
                    $portada->tempName,
                    ['folder' => 'recetify/recipes']
                );
                $recipe->imagen_portada_url = $upload['secure_url'];
            }

            if ($recipe->save(false)) {

                // ✅ FIX: leer URLs de Cloudinary que el JS ya subió
                // El JS envía Recipe[cloudinary_urls][1], [2], [3]
                $cloudinaryUrls = $post['cloudinary_urls'] ?? [];
                foreach ($cloudinaryUrls as $pos => $url) {
                    $pos = (int) $pos;
                    $url = trim($url);
                    if (!$url || !in_array($pos, [1, 2, 3])) continue;

                    $img            = new \app\models\RecipeImage();
                    $img->recipe_id = $recipe->id;
                    $img->image_url = $url;
                    $img->posicion  = $pos;
                    $img->save(false);
                }

                // Tags
                $tagsJson = $post['tags'] ?? '[]';
                $tagNames = json_decode($tagsJson, true) ?? [];
                foreach ($tagNames as $name) {
                    $name = trim($name);
                    if (!$name) continue;
                    $tag = \app\models\Tag::findOne(['name' => $name]);
                    if (!$tag) {
                        $tag       = new \app\models\Tag();
                        $tag->name = $name;
                        $tag->slug = strtolower(str_replace(' ', '-', $name));
                        $tag->save(false);
                    }
                    Yii::$app->db->createCommand()->insert('recipe_tags', [
                        'recipe_id' => $recipe->id,
                        'tag_id'    => $tag->id,
                    ])->execute();
                }

                Yii::$app->session->setFlash('success', 'Receta creada correctamente.');
                return $this->redirect(['site/mis-recetas']);
            }

            Yii::$app->session->setFlash('error', 'Error al guardar la receta.');
        }

        return $this->redirect(['site/mis-recetas']);
    }
}