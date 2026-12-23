<?php
/* footer.php closes the document started by header.php. */
?>
<footer class="site-footer mt-5">
    <div class="container py-4">
        <div class="row g-4">
            <div class="col-md-3">
                <h5>Taster Hub</h5>
                <p class="mb-0">Quality food, simple ordering, and a better local food marketplace.</p>
            </div>
            <div class="col-md-3">
                <h5>Contact</h5>
                <p><i class="bi bi-house-fill"></i> 111/2A Colombo 2</p>
                <p><i class="bi bi-envelope-at-fill"></i> TasterHub@gmail.com</p>
                <p class="mb-0"><i class="bi bi-telephone-fill"></i> +94 112 356 356</p>
            </div>
            <div class="col-md-3">
                <h5>Follow Us</h5>
                <!-- Inline SVG icons are used here so the symbols still show even if an icon-font CDN fails. -->
                <div class="footer-social" aria-label="Follow Taster Hub on social media">
                    <a class="footer-social-link" href="#" aria-label="Facebook" title="Facebook">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M14.5 21v-8h2.75l.5-3.1H14.5V7.95c0-.9.3-1.5 1.65-1.5H18V3.68c-.32-.04-1.4-.13-2.66-.13-2.63 0-4.43 1.61-4.43 4.57V9.9H8v3.1h2.91v8h3.59Z" />
                        </svg>
                    </a>
                    <a class="footer-social-link" href="#" aria-label="Instagram" title="Instagram">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3.25" y="3.25" width="17.5" height="17.5" rx="5" />
                            <circle cx="12" cy="12" r="4" />
                            <circle cx="17.5" cy="6.7" r=".8" fill="currentColor" stroke="none" />
                        </svg>
                    </a>
                    <a class="footer-social-link" href="#" aria-label="WhatsApp" title="WhatsApp">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20.4 11.5a8.34 8.34 0 0 1-12.3 7.35L4 20l1.2-3.86A8.35 8.35 0 1 1 20.4 11.5Z" />
                            <path
                                d="M9 7.6c.2-.5.45-.5.7-.5h.47c.15 0 .35.05.45.35l.62 1.48c.1.25.05.42-.04.58l-.3.48c-.1.15-.22.32-.1.57.12.24.53.86 1.15 1.4.8.71 1.47.93 1.7 1.04.23.1.37.08.5-.08l.65-.76c.17-.2.34-.17.57-.09l1.5.7c.25.12.42.18.48.28.06.1.06.57-.14 1.1-.2.53-1.18 1.02-1.64 1.08-.42.06-.95.2-3.2-.7-2.72-1.07-4.47-3.7-4.6-3.88-.13-.18-1.1-1.45-1.1-2.76 0-1.32.7-1.97.95-2.24Z" />
                        </svg>
                    </a>
                    <a class="footer-social-link" href="#" aria-label="LinkedIn" title="LinkedIn">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M6.25 8.2H3.1V21h3.15V8.2ZM4.67 3A1.84 1.84 0 1 0 4.7 6.68 1.84 1.84 0 0 0 4.67 3ZM21 13.66c0-3.87-2.07-5.67-4.84-5.67-2.23 0-3.23 1.23-3.79 2.1V8.2H9.22V21h3.15v-6.34c0-1.67.32-3.3 2.39-3.3 2.04 0 2.07 1.91 2.07 3.4V21H21v-7.34Z" />
                        </svg>
                    </a>
                    <a class="footer-social-link" href="#" aria-label="YouTube" title="YouTube">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M21.58 7.19a2.98 2.98 0 0 0-2.1-2.11C17.63 4.58 12 4.58 12 4.58s-5.63 0-7.48.5a2.98 2.98 0 0 0-2.1 2.11C1.92 9.05 1.92 12 1.92 12s0 2.95.5 4.81a2.98 2.98 0 0 0 2.1 2.11c1.85.5 7.48.5 7.48.5s5.63 0 7.48-.5a2.98 2.98 0 0 0 2.1-2.11c.5-1.86.5-4.81.5-4.81s0-2.95-.5-4.81ZM10.2 14.95V9.05L15.4 12l-5.2 2.95Z" />
                        </svg>
                    </a>
                </div>
            </div>
            <div class="col-md-3">
                <h5>Newsletter</h5>
                <form onsubmit="event.preventDefault(); alert('Thank you for subscribing!');">
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Enter your email" required>
                        <button class="btn btn-warning" type="submit">Subscribe</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="footer-bottom">&copy; <?php echo date('Y'); ?> Taster Hub. All Rights Reserved.</div>
    </div>
</footer>

<style>
.site-footer {
    background: #fff;
    color: #475467;
    border-top: 1px solid #e4e7ec;
}

.site-footer h5 {
    margin-bottom: 1rem;
    color: #ff5722;
    font-weight: 800;
}

.site-footer p {
    margin-bottom: .48rem;
}

.footer-social {
    display: flex;
    gap: .7rem;
    flex-wrap: wrap;
}

.footer-social .footer-social-link {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    color: #ff5722;
    border: 1px solid #fed7cc;
    border-radius: 50%;
    text-decoration: none;
    transition: transform .2s ease, background-color .2s ease, color .2s ease, border-color .2s ease;
}

.footer-social .footer-social-link svg {
    width: 18px;
    height: 18px;
    fill: currentColor;
}

.footer-social .footer-social-link:nth-child(2) svg,
.footer-social .footer-social-link:nth-child(3) svg {
    fill: none;
}

.footer-social .footer-social-link:hover {
    color: #fff;
    background: #ff5722;
    border-color: #ff5722;
    transform: translateY(-3px);
}

.footer-social .footer-social-link:focus-visible {
    outline: 3px solid rgba(255, 87, 34, .28);
    outline-offset: 3px;
}

.footer-bottom {
    margin-top: 1.8rem;
    padding-top: 1rem;
    border-top: 1px solid #eef0f3;
    color: #98a2b3;
    text-align: center;
    font-size: .9rem;
}
</style>

<!-- Load JavaScript exactly once, after page HTML has been created. -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>
</body>

</html>