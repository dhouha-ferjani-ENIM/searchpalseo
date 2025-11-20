<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

echo "=== SearchPal Simple Test Data Seeder ===" . PHP_EOL . PHP_EOL;

// Get a TI Job ID
$tiJob = DB::table('ti_jobs')->first();

if (!$tiJob) {
    echo "❌ No TI Job found. Please create a TI job first." . PHP_EOL;
    exit(1);
}

echo "✅ Using TI Job: {$tiJob->id}" . PHP_EOL . PHP_EOL;

// Insert generated content directly (without foreign key to page_brief)
$contents = [
    [
        'slug' => 'restaurant-tunisien-paris-guide-complet-2025',
        'title' => 'Restaurant Tunisien Paris : Guide Complet 2025',
        'meta_title' => 'Découvrez les Meilleurs Restaurants Tunisiens à Paris',
        'meta_description' => 'Explorez notre guide complet des restaurants tunisiens à Paris. Découvrez les meilleurs adresses, spécialités culinaires, prix et avis pour une expérience authentique.',
        'primary_keyword' => 'restaurant tunisien paris',
        'word_count' => 1847,
        'content_file' => 'restaurant.html',
    ],
    [
        'slug' => 'marketing-digital-tunisie-strategies-2025',
        'title' => 'Marketing Digital Tunisie : Stratégies Gagnantes 2025',
        'meta_title' => 'Guide Complet du Marketing Digital en Tunisie',
        'meta_description' => 'Découvrez les stratégies de marketing digital les plus efficaces en Tunisie. Guide complet avec études de cas, outils et conseils d\'experts pour réussir en 2025.',
        'primary_keyword' => 'marketing digital tunisie',
        'word_count' => 2134,
        'content_file' => 'marketing.html',
    ],
    [
        'slug' => 'plombier-paris-tarifs-services-247',
        'title' => 'Plombier Paris : Tarifs et Services 24/7',
        'meta_title' => 'Trouver un Plombier Professionnel à Paris - Guide 2025',
        'meta_description' => 'Comparez les tarifs et services des plombiers à Paris. Interventions d\'urgence 24/7, devis gratuits, professionnels certifiés. Guide complet avec prix moyens.',
        'primary_keyword' => 'plombier paris',
        'word_count' => 1623,
        'content_file' => 'plumber.html',
    ],
];

// Define HTML content inline
$restaurantContent = '<h1>Restaurant Tunisien Paris : Guide Complet 2025</h1><p>La cuisine tunisienne s\'impose comme l\'une des gastronomies méditerranéennes les plus appréciées à Paris. Riche en saveurs, en épices et en traditions culinaires ancestrales, elle attire chaque année des milliers de gourmets en quête d\'authenticité.</p><h2>Les Meilleurs Restaurants Tunisiens de Paris</h2><p>Paris compte une quarantaine de restaurants tunisiens répartis dans différents arrondissements. Les quartiers comme Belleville, le Marais, et le 18ème arrondissement concentrent la majorité de ces établissements.</p><h2>Spécialités Culinaires</h2><p>La cuisine tunisienne se caractérise par une grande diversité de plats. Les incontournables incluent les bricks à l\'œuf, le couscous au poisson, et les tajines tunisiens.</p><h3>Entrées Traditionnelles</h3><ul><li>Brick à l\'œuf : 6-8€</li><li>Salade mechouia : 5-7€</li><li>Houmous maison : 4-6€</li></ul><h2>Prix et Budgets</h2><p>Pour un repas complet comptez entre 20 et 35€ par personne. Les formules midi proposent des tarifs autour de 12-15€.</p><h2>Conclusion</h2><p>La richesse de la gastronomie tunisienne se reflète dans la diversité des restaurants parisiens offrant une expérience culinaire authentique et savoureuse.</p>';

$marketingContent = '<h1>Marketing Digital Tunisie : Stratégies Gagnantes 2025</h1><p>Le marketing digital en Tunisie connaît une croissance exponentielle. Avec plus de 8 millions d\'internautes, les entreprises découvrent le potentiel du marketing en ligne.</p><h2>État des Lieux du Digital en Tunisie</h2><p>La transformation digitale s\'accélère avec des investissements dans les infrastructures technologiques. Facebook reste la plateforme la plus utilisée avec 7 millions d\'utilisateurs actifs.</p><h2>Les Piliers d\'une Stratégie Digitale</h2><h3>1. Référencement Naturel (SEO)</h3><p>Le SEO représente l\'investissement le plus rentable sur le long terme. L\'optimisation technique, la création de contenu de qualité et l\'obtention de backlinks sont essentiels.</p><h3>2. Réseaux Sociaux</h3><p>Facebook Marketing offre un ciblage précis par localisation et intérêts. Instagram se positionne comme la plateforme idéale pour les marques visuelles.</p><h2>Outils Essentiels</h2><ul><li>Google Analytics pour analyser le trafic</li><li>Facebook Business Suite pour les statistiques</li><li>Hootsuite pour la planification</li><li>SEMrush pour le SEO</li></ul><h2>Budget Marketing Digital</h2><p>Un investissement de 1000-2000 dinars par mois permet de mettre en place une stratégie incluant la gestion des réseaux sociaux et des campagnes publicitaires.</p><h2>Conclusion</h2><p>Le marketing digital en Tunisie offre des opportunités exceptionnelles. La combinaison d\'un SEO solide et d\'une présence active sur les réseaux sociaux permet d\'atteindre efficacement l\'audience tunisienne.</p>';

$plumberContent = '<h1>Plombier Paris : Tarifs et Services 24/7</h1><p>Trouver un plombier compétent à Paris nécessite de connaître les tarifs, les certifications et les bonnes pratiques pour éviter les arnaques.</p><h2>Tarifs Moyens des Plombiers Parisiens</h2><p>Les tarifs varient entre 45 et 80€ de l\'heure en journée, avec des frais de déplacement de 30-50€. Les interventions d\'urgence peuvent atteindre 150-200€ de l\'heure.</p><h3>Grille Tarifaire</h3><ul><li>Taux horaire jour : 45-80€/h</li><li>Taux horaire nuit : 120-200€/h</li><li>Frais de déplacement : 30-50€</li><li>Débouchage canalisation : 90-150€</li><li>Remplacement robinet : 80-150€</li></ul><h2>Services de Plomberie</h2><h3>Dépannage d\'Urgence 24/7</h3><p>Les plombiers d\'urgence interviennent dans un délai de 30 minutes à 2 heures. Avant leur arrivée, coupez l\'arrivée d\'eau générale.</p><h3>Installation et Rénovation</h3><p>La réfection d\'une salle de bain coûte entre 3000 et 8000€ en main-d\'œuvre. Les travaux incluent le remplacement des sanitaires et la mise aux normes.</p><h2>Comment Choisir Son Plombier</h2><p>Recherchez des artisans avec qualifications RGE, assurance décennale et responsabilité civile professionnelle. Vérifiez l\'inscription à la Chambre des Métiers.</p><h2>Prévention et Entretien</h2><ul><li>Ne jetez jamais de graisses dans l\'évier</li><li>Utilisez des filtres sur les évacuations</li><li>Contrôlez régulièrement votre compteur</li><li>Détartrez le chauffe-eau annuellement</li></ul><h2>Conclusion</h2><p>Choisir un plombier nécessite vigilance et préparation. En connaissant les tarifs moyens et en vérifiant les certifications, vous maximisez vos chances de trouver un professionnel compétent.</p>';

$contentMap = [
    'restaurant.html' => $restaurantContent,
    'marketing.html' => $marketingContent,
    'plumber.html' => $plumberContent,
];

echo "📝 Inserting generated content..." . PHP_EOL . PHP_EOL;

foreach ($contents as $data) {
    try {
        // Check if already exists
        $existing = DB::table('generated_contents')->where('slug', $data['slug'])->first();
        if ($existing) {
            echo "⏭️  Skipping {$data['slug']} (already exists)" . PHP_EOL;
            continue;
        }

        DB::table('generated_contents')->insert([
            'ti_job_id' => $tiJob->id,
            'page_brief_id' => null, // Nullable for testing
            'slug' => $data['slug'],
            'title' => $data['title'],
            'meta_title' => $data['meta_title'],
            'meta_description' => $data['meta_description'],
            'primary_keyword' => $data['primary_keyword'],
            'content' => $contentMap[$data['content_file']] ?? '<p>Content not found</p>',
            'word_count' => $data['word_count'],
            'tokens_used' => rand(2500, 4500),
            'generation_time' => rand(15, 35) + (rand(0, 99) / 100),
            'status' => 'COMPLETE',
            'error_message' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        echo "✅ Created: {$data['title']} ({$data['word_count']} words)" . PHP_EOL;
    } catch (\Exception $e) {
        echo "❌ Error creating {$data['slug']}: " . $e->getMessage() . PHP_EOL;
    }
}

echo PHP_EOL . "=== Verifying Data ===" . PHP_EOL . PHP_EOL;

$count = DB::table('generated_contents')->count();
echo "📊 Total Generated Contents: {$count}" . PHP_EOL . PHP_EOL;

if ($count > 0) {
    $sample = DB::table('generated_contents')->first();
    echo "📝 Sample Content:" . PHP_EOL;
    echo "   - ID: {$sample->id}" . PHP_EOL;
    echo "   - Title: {$sample->title}" . PHP_EOL;
    echo "   - Slug: {$sample->slug}" . PHP_EOL;
    echo "   - Word Count: {$sample->word_count}" . PHP_EOL;
    echo "   - Status: {$sample->status}" . PHP_EOL;
}

echo PHP_EOL . "✅ Seeding completed!" . PHP_EOL;
