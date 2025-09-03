    </main>

    <!-- ZMIANA: Ulepszony modal z podziałem na Opis i How-To -->
    <div class="modal fade" id="exerciseInfoModal" tabindex="-1" aria-labelledby="exerciseInfoModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="exerciseInfoModalLabel">Informacje o ćwiczeniu</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <h6 class="text-muted">Opis</h6>
            <div id="exercise-description-content" class="mb-4"></div>
            
            <div id="exercise-howto-wrapper">
                <h6 class="text-muted border-top pt-3">Jak wykonać?</h6>
                <div id="exercise-howto-content"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <footer class="container text-center text-muted py-4 mt-auto">
        <small>SiłaLog © <?= date('Y') ?> - Prosta aplikacja do śledzenia treningów.</small>
    </footer>

    <!-- SKRYPTY BOOTSTRAP -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- NASZ SKRYPT APLIKACJI JS -->
    <script src="assets/js/app.js" type="module"></script>
</body>
</html>