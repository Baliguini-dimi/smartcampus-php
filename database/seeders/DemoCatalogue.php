<?php

namespace Database\Seeders;

/** Invented names and programmes. Any resemblance to a person or a school is accidental. */
class DemoCatalogue
{
    public const LAST_NAMES = [
        'Kouassi', 'Kouamé', 'Koffi', 'Konan', 'N’Guessan', 'Yao', 'Kouadio', 'Aka', 'Assi', 'Brou', 'Tanoh', 'Ehui', 'Gnagne', 'Zadi', 'Gbagba', 'Séry', 'Dago', 'Guédé',
        'Coulibaly', 'Ouattara', 'Traoré', 'Koné', 'Touré', 'Diabaté', 'Bamba', 'Soro', 'Silué', 'Yéo', 'Doumbia', 'Fofana', 'Cissé', 'Sanogo', 'Dembélé', 'Kéita',
        'Ouédraogo', 'Sawadogo', 'Kaboré', 'Zongo', 'Diallo', 'Barry', 'Sow', 'Camara', 'Condé', 'Agbodjan', 'Mensah', 'Adjovi', 'Hounkpatin', 'Ndiaye', 'Diop', 'Moussavou',
        'Kouassi-Yao', 'Aka-Assi', 'Bamba-Koné',
    ];

    public const FIRST_NAMES = [
        'F' => ['Awa', 'Aya', 'Adjoua', 'Akissi', 'Affoué', 'Amenan', 'Ahou', 'Fatoumata', 'Mariam', 'Aminata', 'Kadidiatou', 'Salimata', 'Grâce', 'Esther', 'Ruth', 'Marie-Ange', 'Prisca', 'Christelle', 'Nadège', 'Aïcha', 'Rokia', 'Inès', 'Flora', 'Bénédicte', 'Josiane'],
        'M' => ['Kouakou', 'Yao', 'Koffi', 'Kouamé', 'Konan', 'Ibrahim', 'Moussa', 'Seydou', 'Abdoulaye', 'Issouf', 'Mamadou', 'Jean-Marc', 'Emmanuel', 'Serge', 'Didier', 'Franck', 'Junior', 'Arsène', 'Cédric', 'Hervé', 'Lassina', 'Ousmane', 'Wilfried', 'Boris', 'Landry'],
    ];

    public const PLACES = ['Abidjan', 'Bouaké', 'Daloa', 'Korhogo', 'San-Pédro', 'Yamoussoukro', 'Man', 'Gagnoa', 'Abengourou', 'Bobo-Dioulasso', 'Ouagadougou', 'Bamako', 'Lomé', 'Cotonou'];

    /** code => [cycle, name, description, capacity, fees by year, subjects by year] */
    public const PROGRAMS = [
        'IDA' => ['bts', 'Informatique développeur d’applications', 'Écrire, tester et installer des applications pour les entreprises. Projets en équipe et stage de fin de formation.', 100, [450000, 480000],
            [['Algorithmique', 'Programmation web', 'Bases de données', 'Mathématiques générales', 'Architecture des ordinateurs', 'Français', 'Anglais technique', 'Droit du numérique', 'Systèmes d’exploitation', 'Économie générale'],
                ['Programmation objet', 'Développement mobile', 'Administration de bases', 'Mathématiques appliquées', 'Réseaux locaux', 'Techniques d’expression', 'Anglais professionnel', 'Gestion de projet', 'Sécurité des applications', 'Économie d’entreprise']]],
        'LOG' => ['bts', 'Logistique et transport', 'Organiser les stocks, le transit portuaire et la livraison. Visites de plateformes et stage en entreprise.', 100, [420000, 450000],
            [['Bases de la logistique', 'Gestion des stocks', 'Transport routier', 'Mathématiques financières', 'Géographie des transports', 'Français', 'Anglais commercial', 'Droit des affaires', 'Bureautique', 'Comptabilité générale'],
                ['Transit et douane', 'Entreposage', 'Transport maritime', 'Statistiques', 'Gestion des achats', 'Techniques d’expression', 'Anglais des transports', 'Droit des transports', 'Qualité et sécurité', 'Contrôle de gestion']]],
        'COM' => ['bts', 'Communication visuelle', 'Concevoir affiches, vidéos et supports de marque, de l’idée à l’impression.', 60, [480000, 500000],
            [['Dessin et composition', 'Typographie', 'Photographie', 'Histoire de l’art', 'Infographie', 'Français', 'Anglais', 'Droit de l’image', 'Marketing', 'Sociologie des médias'],
                ['Identité visuelle', 'Montage vidéo', 'Mise en page', 'Culture visuelle africaine', 'Conception d’interfaces', 'Techniques d’expression', 'Anglais professionnel', 'Gestion d’agence', 'Publicité', 'Projet de fin d’études']]],
        'INFO' => ['licence', 'Informatique', 'Comprendre les systèmes, les données et les logiciels, puis choisir une spécialité en troisième année.', 100, [600000, 620000, 650000],
            [['Algorithmique', 'Programmation C', 'Analyse', 'Algèbre linéaire', 'Architecture', 'Systèmes', 'Anglais', 'Expression écrite', 'Culture numérique', 'Méthodologie'],
                ['Structures de données', 'Bases de données', 'Probabilités', 'Analyse numérique', 'Réseaux', 'Programmation web', 'Anglais technique', 'Économie', 'Génie logiciel', 'Projet tutoré'],
                ['Développement avancé', 'Sécurité informatique', 'Apprentissage automatique', 'Statistiques', 'Administration systèmes', 'Services en nuage', 'Anglais professionnel', 'Droit du numérique', 'Entrepreneuriat', 'Projet de licence']]],
        'GES' => ['licence', 'Sciences de gestion', 'Comptabilité, finance et organisation, avec des cas d’entreprises de la sous-région.', 100, [550000, 570000, 600000],
            [['Comptabilité générale', 'Microéconomie', 'Mathématiques', 'Statistiques descriptives', 'Droit civil', 'Management', 'Anglais', 'Expression écrite', 'Informatique de gestion', 'Méthodologie'],
                ['Comptabilité analytique', 'Macroéconomie', 'Mathématiques financières', 'Probabilités', 'Droit commercial', 'Marketing', 'Anglais des affaires', 'Fiscalité', 'Tableur avancé', 'Ressources humaines'],
                ['Finance d’entreprise', 'Contrôle de gestion', 'Audit', 'Économétrie', 'Droit OHADA', 'Stratégie', 'Anglais professionnel', 'Fiscalité approfondie', 'Entrepreneuriat', 'Rapport de stage']]],
        'AGR' => ['licence', 'Agronomie', 'Sols, cultures et élevage en zone tropicale. Travaux pratiques chaque semaine sur la parcelle de l’école.', 60, [580000, 600000, 630000],
            [['Biologie végétale', 'Chimie générale', 'Mathématiques', 'Physique', 'Géologie', 'Écologie', 'Anglais', 'Expression écrite', 'Informatique', 'Travaux de terrain'],
                ['Pédologie', 'Biochimie', 'Statistiques', 'Génétique', 'Cultures vivrières', 'Zootechnie', 'Anglais technique', 'Économie rurale', 'Topographie', 'Stage de ferme'],
                ['Cultures de rente', 'Irrigation', 'Protection des plantes', 'Agroforesterie', 'Transformation des produits', 'Machinisme', 'Anglais professionnel', 'Gestion d’exploitation', 'Vulgarisation', 'Mémoire de licence']]],
        'RES' => ['master', 'Réseaux et systèmes', 'Concevoir et protéger les réseaux d’une grande organisation.', 40, [900000, 950000],
            [['Réseaux avancés', 'Systèmes distribués', 'Cryptographie', 'Virtualisation', 'Supervision', 'Réseaux mobiles', 'Anglais', 'Gestion de projet', 'Droit et sécurité', 'Séminaire'],
                ['Sécurité offensive et défense', 'Architecture d’entreprise', 'Automatisation', 'Réponse aux incidents', 'Audit de sécurité', 'Objets connectés', 'Communication scientifique', 'Management d’équipe', 'Méthode de recherche', 'Préparation du mémoire']]],
        'MSC' => ['master', 'Management de la chaîne logistique', 'Piloter les flux du port au client final, dans un contexte régional.', 40, [850000, 900000],
            [['Stratégie logistique', 'Prévision de la demande', 'Achats internationaux', 'Recherche opérationnelle', 'Systèmes d’information', 'Finance', 'Anglais', 'Négociation', 'Droit international', 'Séminaire'],
                ['Pilotage des flux', 'Logistique portuaire', 'Gestion des risques', 'Développement durable', 'Analyse de données', 'Commerce régional', 'Communication scientifique', 'Management d’équipe', 'Méthode de recherche', 'Préparation du mémoire']]],
    ];
}
