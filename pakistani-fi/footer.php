</main>
<footer class="foot">
	<div class="wrap">
		<div>
			<p class="big"><?php bloginfo( 'name' ); ?></p>
			<p lang="ur" dir="rtl" class="urdu">فن لینڈ میں پاکستانیوں کا اپنا گھر</p>
			<?php if ( get_theme_mod( 'pf_linkedin', PF_LINKEDIN ) ) : ?>
			<p class="social"><a href="<?php echo esc_url( get_theme_mod( 'pf_linkedin', PF_LINKEDIN ) ); ?>" rel="me noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 1h18a2 2 0 0 1 2 2v18a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2zm1.300 8.300v10.400h3.200V9.300zM5.900 4.200a1.900 1.900 0 1 0 0 3.800 1.900 1.900 0 0 0 0-3.800zM9.700 9.300v10.400h3.200v-5.500c0-1.500.7-2.300 1.900-2.300s1.700.8 1.700 2.300v5.500h3.200v-6.200c0-2.900-1.500-4.400-3.700-4.400-1.500 0-2.500.7-3.100 1.600V9.300z"/></svg>Follow us on LinkedIn</a></p>
			<?php endif; ?>
			<?php echo function_exists( 'pf_whatsapp_button' ) ? pf_whatsapp_button( 'as-link' ) : ''; // phpcs:ignore -- escaped inside. ?>
		</div>
		<ul>
			<li><a href="<?php echo esc_url( pf_url( 'share-event' ) ); ?>">Share an event</a></li>
			<li><a href="<?php echo esc_url( pf_url( 'share-highlights' ) ); ?>">Share event highlights</a></li>
			<?php if ( post_type_exists( 'pf_funeral' ) ) : ?><li><a href="<?php echo esc_url( pf_url( 'announce-funeral' ) ); ?>">Announce a funeral</a></li><?php endif; ?>
			<li><a href="<?php echo esc_url( pf_url( 'list-business' ) ); ?>">List your business</a></li>
			<li><a href="<?php echo esc_url( pf_url( 'share-profile' ) ); ?>">Share your profile</a></li>
			<li><a href="<?php echo esc_url( pf_url( 'share-story' ) ); ?>">Share your story</a></li>
		</ul>
		<ul>
			<?php if ( pf_has_page( 'newsletter' ) ) : ?><li><a href="<?php echo esc_url( pf_url( 'newsletter' ) ); ?>">Weekly newsletter</a></li><?php endif; ?>
			<li><a href="<?php echo esc_url( pf_url( 'contact' ) ); ?>">Contact us</a></li>
			<?php if ( pf_has_page( 'embassy' ) ) : ?><li><a href="<?php echo esc_url( pf_url( 'embassy' ) ); ?>">Embassy contacts and visits</a></li><?php endif; ?>
			<li><a href="<?php echo esc_url( pf_url( 'house-rules' ) ); ?>">House rules</a></li>
			<li><a href="<?php echo esc_url( pf_url( 'report' ) ); ?>">Report something</a></li>
			<?php if ( get_privacy_policy_url() ) : ?><li><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Privacy notice</a></li><?php endif; ?>
		</ul>
	</div>
</footer>
<script>
{
	const b = document.querySelector('.menu-btn'), n = document.getElementById('nav');
	b.addEventListener('click', () => b.setAttribute('aria-expanded', n.classList.toggle('open')));
}
</script>
<?php wp_footer(); ?>
</body>
</html>
