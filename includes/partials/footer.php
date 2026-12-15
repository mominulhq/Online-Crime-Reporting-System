<?php /** Public page footer. Pages may set $pageScripts (list of asset paths). */ ?>
</main>

<footer class="site-footer mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="<?= asset('img/logo.svg') ?>" alt="" width="30" height="30">
                    <strong class="text-white">Online Crime Reporting System</strong>
                </div>
                <p class="mb-0">A citizen-facing portal to report incidents to the police, follow each case through to
                    resolution, and see where and when crime is reported across the eight divisions of Bangladesh.</p>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="footer-heading">Citizens</h2>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= url('report.php') ?>">File a report</a></li>
                    <li><a href="<?= url('track.php') ?>">Track a report</a></li>
                    <li><a href="<?= url('statistics.php') ?>">Crime statistics</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h2 class="footer-heading">Emergency numbers</h2>
                <ul class="list-unstyled footer-links">
                    <li><i class="bi bi-telephone"></i> National Emergency Service: <strong>999</strong></li>
                    <li><i class="bi bi-telephone"></i> Women &amp; child violence helpline: <strong>109</strong></li>
                    <li><i class="bi bi-person-badge"></i> <a href="<?= url('login.php') ?>">Officer portal</a></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 small">
            <span>&copy; 2022&ndash;<?= date('Y') ?> Mominul Haque &amp; Proshenjit Karmakar</span>
            <span>Released under the GNU GPL v3.0</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<?php foreach (($pageScripts ?? []) as $src): ?>
    <script src="<?= str_starts_with($src, 'http') ? e($src) : asset($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
