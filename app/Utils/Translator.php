<?php

declare(strict_types=1);

namespace App\Utils;

final class Translator
{
    /** @var array<string, array<string, string>> */
    private const MESSAGES = [
        'en' => [
            'Open menu' => 'Open menu',
            'Main navigation' => 'Main navigation',
            'Tableau de bord' => 'Dashboard',
            'Mes notes' => 'My grades',
            'Mes classes' => 'My classes',
            'Classes' => 'Classes',
            'Classe' => 'Class',
            'Corbeille' => 'Trash',
            'Journal' => 'Audit log',
            'Préférences' => 'Preferences',
            'Administrateur' => 'Administrator',
            'Professeur' => 'Teacher',
            'Élève' => 'Student',
            'Utilisateur' => 'User',
            'Se déconnecter' => 'Log out',
            'Mes préférences' => 'My preferences',
            'Choisissez la langue de l’interface.' => 'Choose the interface language.',
            'Langue' => 'Language',
            'Français' => 'French',
            'Anglais' => 'English',
            'Enregistrer' => 'Save',
            'Préférences enregistrées.' => 'Preferences saved.',
            'Gestion administrative' => 'Administration',
            'Espace professeur' => 'Teacher area',
            'Fiche élève' => 'Student record',
            'Journal des actions' => 'Activity log',
            'Notes de l’élève' => 'Student grades',
            'Accès refusé' => 'Access denied',
            'Langue non prise en charge.' => 'Unsupported language.',
            'Moyennes des élèves' => 'Student averages',
            'Mon tableau de bord' => 'My dashboard',
            'Gérer classes, matières et élèves' => 'Manage classes, subjects and students',
            'Recherche' => 'Search',
            'Trier par' => 'Sort by',
            'Ordre' => 'Order',
            'Filtrer' => 'Filter',
            'Réinitialiser' => 'Reset',
            'Toutes' => 'All',
            'Croissant (A à Z / plus petit au plus grand)' => 'Ascending (A to Z / lowest to highest)',
            'Décroissant (Z à A / plus grand au plus petit)' => 'Descending (Z to A / highest to lowest)',
            'Aucun élève ne correspond à cette classe.' => 'No student matches this class.',
            'Aucune note pour le moment.' => 'No grades yet.',
            'Les notes apparaîtront ici dès qu’elles seront saisies.' => 'Grades will appear here when they are entered.',
            'Moyenne générale' => 'Overall average',
            'Actions' => 'Actions',
            'Voir les notes' => 'View grades',
            'Élève' => 'Student',
            'Matricule' => 'Student ID',
            'Classe actuelle :' => 'Current class:',
            'Matière' => 'Subject',
            'Moyenne' => 'Average',
            'Aucune note n’a encore été publiée.' => 'No grades have been published yet.',
            'Aucune moyenne par matière n’est disponible.' => 'No subject averages are available.',
            'Élèves suivis' => 'Students tracked',
            'Évaluations' => 'Assessments',
            'Moyenne de mes matières' => 'Average across my subjects',
            'Rechercher une classe' => 'Search for a class',
            'Résultat' => 'Result',
            'Évaluation' => 'Assessment',
            'Statut' => 'Status',
            'Date' => 'Date',
            'Note' => 'Grade',
            'Note brute' => 'Raw grade',
            'Aucun résultat pour ces filtres.' => 'No results for these filters.',
            'Aucune matière ou évaluation n’est associée à vos classes.' => 'No subject or assessment is associated with your classes.',
            'Les matières et évaluations apparaîtront ici dès leur création.' => 'Subjects and assessments will appear here once created.',
            'Aucune note ne correspond à ces filtres.' => 'No grades match these filters.',
            'Aucune classe ne vous est attribuée.' => 'No class is assigned to you.',
            'Aucune classe ne correspond à votre recherche.' => 'No class matches your search.',
            'Appliquer' => 'Apply',
            'Niveau' => 'Level',
            'Effectif' => 'Enrollment',
            'Croissant' => 'Ascending',
            'Décroissant' => 'Descending',
            'Élève, matricule ou classe' => 'Student, ID or class',
            'Moyenne générale :' => 'Overall average:',
            'Rang :' => 'Rank:',
            'Aucune note n\'a encore été publiée.' => 'No grades have been published yet.',
            'Aucune moyenne par matière n\'est disponible.' => 'No subject averages are available.',
            'Les notes sont sur 20' => 'Grades are out of 20',
            'résultat' => 'result',
            'résultats' => 'results',
            'matière/évaluation' => 'subject/assessment',
            'matières/évaluations' => 'subjects/assessments',
            'Absent' => 'Absent',
            'Non noté' => 'Not graded',
            'Noté' => 'Graded',
            'Moyenne = moyenne des notes sur 20 dans vos matières (absences exclues).' => 'Average = average grade out of 20 in your subjects (absences excluded).',
            'Nom, niveau ou matière' => 'Name, level or subject',
            'Retour au tableau de bord' => 'Back to dashboard',
        ],
    ];

    public static function translate(string $message, string $language): string
    {
        if ($language === 'en') {
            return self::MESSAGES['en'][$message] ?? $message;
        }

        return $message;
    }
}
