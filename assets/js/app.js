// =========================================================================
// === GŁÓWNY PLIK INICJUJĄCY APLIKACJĘ (app.js) ===
// =========================================================================

// --- KROK 1: IMPORT WSZYSTKICH POTRZEBNYCH MODUŁÓW ---

// Moduły globalne (działają na każdej stronie)
import { handleThemeToggle } from './modules/theme.js';
import { handleDeleteButtons, handleExerciseInfoModal } from './modules/common.js';

// Moduły specyficzne dla poszczególnych podstron
import { handleWorkoutForm } from './modules/workout.js';
import { handlePlanFiltering, handlePlanEditMode, handlePlanImport } from './modules/plans.js';
import { handleExerciseFiltering } from './modules/exercises.js';
import { handleStatsForm } from './modules/stats.js';
import { handleGoalsPage, handleGoalsFiltering } from './modules/goals.js';
import { initializeCommunityFeed } from './modules/community.js';
import { initializeWorkoutFilters } from './modules/workoutFilter.js';
import { initializeSharedWorkout } from './modules/shared_workout.js';

/**
 * Główna funkcja inicjująca, uruchamiana po załadowaniu drzewa DOM.
 * Organizuje kod w logiczne bloki: najpierw globalne, potem specyficzne.
 */
function initialize() {
    
    // --- SEKCJA GLOBALNA (uruchamiana zawsze) ---
    // Inicjalizujemy funkcje, które muszą być dostępne na każdej stronie.
    
    // Inicjalizacja komponentów Bootstrapa (Popovers, Tooltips)
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    [...popoverTriggerList].map(popoverTriggerEl => new bootstrap.Popover(popoverTriggerEl));
    
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));

    // Uruchomienie globalnych listenerów (przełącznik motywu, przyciski usuwania, modal info)
    handleThemeToggle();
    handleDeleteButtons();
    handleExerciseInfoModal();

    
    // --- SEKCJA SPECYFICZNA (uruchamiana warunkowo) ---
    // Sprawdzamy, na jakiej stronie jesteśmy, szukając unikalnego elementu,
    // i uruchamiamy tylko ten kod, który jest na niej potrzebny.
    
    // Strona treningu solo (log_workout.php) i kreator planów
    const workoutForm = document.getElementById('workout-form');
    if (workoutForm) {
        handleWorkoutForm(workoutForm);
        initializeWorkoutFilters();
    }
    
    const planCreatorForm = document.getElementById('plan-creator-form');
    if (planCreatorForm) {
        handleWorkoutForm(planCreatorForm); 
    }
    
    // Strona z planami (plans.php)
    const plansContainer = document.getElementById('plans-container');
    if (plansContainer) {
        handlePlanEditMode();
        handlePlanFiltering();
        handlePlanImport();
    }
    
    // Strona zarządzania ćwiczeniami (manage_exercises.php)
    const exerciseListPage = document.getElementById('exercise-list-container');
    if (exerciseListPage) {
        handleExerciseFiltering();
    }

    // Strona statystyk (stats.php)
    const statsForm = document.getElementById('stats-form');
    if (statsForm) {
        handleStatsForm(statsForm);
    }

    // Strona celów (goals.php)
    const goalsAccordion = document.getElementById('goalsAccordion');
    if (goalsAccordion) {
        handleGoalsPage(goalsAccordion.closest('form'));
        handleGoalsFiltering();
    }

    // Strona społeczności (community.php)
    const communityFeed = document.querySelector('.activity-feed');
    if (communityFeed) {
        initializeCommunityFeed();
    }

    // Strona treningu wspólnego (shared_workout.php)
    const sharedWorkoutContainer = document.getElementById('live-workout-container');
    if (sharedWorkoutContainer) {
        initializeSharedWorkout();
    }
}

// Uruchom całą aplikację po załadowaniu strony
document.addEventListener('DOMContentLoaded', initialize);