<?php
/**
 * Sidebar and its two widgets: the genre list and the tabbed "Top" list.
 *
 * @package fmovie
 */

defined( 'ABSPATH' ) || exit;

function fmovie_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar', 'fmovie' ),
			'id'            => 'sidebar-1',
			'description'   => __( 'Add widgets here to appear in your right sidebar.', 'fmovie' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">' . "\n",
			'after_widget'  => "</div>\n",
			'before_title'  => '<div class="head">' . "\n" . '<div class="start">' . "\n" . '<h2 class="title text-truncate"><i class="bi bi-file-play-fill"></i> ',
			'after_title'   => "</h2>\n</div>\n</div>\n",
		)
	);

	register_widget( 'FMovie_Genres_Widget' );
	register_widget( 'FMovie_Top_Widget' );
	register_widget( 'FMovie_Commented_Widget' );
}
add_action( 'widgets_init', 'fmovie_widgets_init' );

/**
 * Forgets the cached "Most Commented" list when a comment is added, approved,
 * removed or its status changes, so the box stays in step.
 */
function fmovie_flush_commented_cache(): void {
	delete_transient( 'fmovie_most_commented' );
}
add_action( 'wp_insert_comment', 'fmovie_flush_commented_cache' );
add_action( 'transition_comment_status', 'fmovie_flush_commented_cache' );
add_action( 'deleted_comment', 'fmovie_flush_commented_cache' );

/**
 * Genres with the number of titles in each.
 */
class FMovie_Genres_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'categories_custom',
			__( 'Genre', 'fmovie' ),
			array(
				'classname'   => 'widget_categories widget_categories_custom',
				'description' => __( 'A list of genres, with slightly tweaked output.', 'fmovie' ),
			)
		);
	}

	/**
	 * @param array $args     Sidebar markup.
	 * @param array $instance Widget settings.
	 */
	public function widget( $args, $instance ): void {
		$title  = apply_filters( 'widget_title', empty( $instance['title'] ) ? __( 'Genre', 'fmovie' ) : $instance['title'], $instance, $this->id_base );
		$genres = get_categories(
			array(
				'orderby' => 'name',
				'parent'  => 0,
				'exclude' => fmovie_hidden_category_ids(),
			)
		);

		echo $args['before_widget'] . $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<ul class="list-group">' . "\n";
		foreach ( $genres as $genre ) {
			printf(
				'<li class="cat-item cat-item-%d%s"><a href="%s"><span class="cat-name">%s</span> <span class="cat-count">%d</span></a></li>' . "\n",
				(int) $genre->term_id,
				is_category( $genre->term_id ) ? ' current-cat' : '',
				esc_url( get_category_link( $genre ) ),
				esc_html( $genre->name ),
				(int) $genre->count
			);
		}
		echo "</ul>\n" . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 */
	public function update( $new_instance, $old_instance ): array {
		return array( 'title' => sanitize_text_field( $new_instance['title'] ?? '' ) );
	}

	/**
	 * @param array $instance Widget settings.
	 */
	public function form( $instance ): void {
		printf(
			'<p><label for="%1$s">%2$s</label> <input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s"></p>',
			esc_attr( $this->get_field_id( 'title' ) ),
			esc_html__( 'Title:', 'fmovie' ),
			esc_attr( $this->get_field_name( 'title' ) ),
			esc_attr( $instance['title'] ?? '' )
		);
	}
}

/**
 * "Top" box: the most viewed titles of today, of the last 7 days and of the
 * last 30 days, in three tabs. Only the title of the box can be changed.
 */
class FMovie_Top_Widget extends WP_Widget {

	/** Titles in each tab. */
	private const NUMBER = 10;

	public function __construct() {
		parent::__construct(
			'tabs_widget',
			__( 'Top titles', 'fmovie' ),
			array(
				'classname'   => 'tabs_widget',
				'description' => __( 'The most viewed titles of the day, the week and the month.', 'fmovie' ),
			)
		);
	}

	/**
	 * Tabs: name => days counted.
	 *
	 * @return array<string,int>
	 */
	private function tabs(): array {
		return array(
			__( 'Day', 'fmovie' )   => 1,
			__( 'Week', 'fmovie' )  => 7,
			__( 'Month', 'fmovie' ) => 30,
		);
	}

	/**
	 * IDs of the most viewed titles of the last days.
	 *
	 * When the period has too few views (a new site, a quiet day) the list is
	 * filled with the most viewed titles of all time, then the latest ones.
	 *
	 * @param int $days Days counted.
	 * @return int[]
	 */
	private function titles( int $days ): array {
		$key = 'fmovie_top_' . $days;
		$ids = get_transient( $key );

		if ( is_array( $ids ) ) {
			return $ids;
		}

		$base = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);

		$ids  = array_slice( fmovie_views_top( $days, self::NUMBER ), 0, self::NUMBER );
		$fill = array(
			array(
				'meta_key' => 'post_views_count', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'  => array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				),
			),
			array( 'orderby' => 'date' ),
		);

		foreach ( $fill as $order ) {
			if ( count( $ids ) >= self::NUMBER ) {
				break;
			}

			$ids = array_merge(
				$ids,
				get_posts(
					$base + $order + array(
						'post__not_in'   => $ids,
						'posts_per_page' => self::NUMBER - count( $ids ),
						'order'          => 'DESC',
					)
				)
			);
		}

		$ids = array_map( 'intval', $ids );
		set_transient( $key, $ids, 10 * MINUTE_IN_SECONDS );

		return $ids;
	}

	/**
	 * @param array $args     Sidebar markup.
	 * @param array $instance Widget settings.
	 */
	public function widget( $args, $instance ): void {
		global $post;

		$title = trim( (string) ( $instance['title'] ?? '' ) );
		$tab   = 0;

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="head">
			<div class="start">
				<h2 class="title"><i class="bi bi-file-play-fill"></i> <?php echo esc_html( '' !== $title ? $title : __( 'Top 10', 'fmovie' ) ); ?></h2>
			</div>
			<div class="end">
				<div class="tabs top">
					<?php foreach ( array_keys( $this->tabs() ) as $index => $name ) : ?>
						<span class="tab<?php echo 0 === $index ? ' active' : ''; ?>" data-panel="<?php echo esc_attr( $this->id . '-' . ( $index + 1 ) ); ?>"><a href="#<?php echo esc_attr( $this->id . '-' . ( $index + 1 ) ); ?>" class="top_link"><?php echo esc_html( $name ); ?></a></span>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<div class="body tab_container">
			<?php foreach ( $this->tabs() as $days ) : ?>
				<div id="<?php echo esc_attr( $this->id . '-' . ( ++$tab ) ); ?>" class="tab_content scaff top9 items"<?php echo 1 === $tab ? '' : ' hidden'; ?>>
					<?php
					foreach ( $this->titles( $days ) as $number => $post_id ) {
						$post = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
						setup_postdata( $post );
						get_template_part( 'template-parts/content/content', 'mini', array( 'number' => $number + 1 ) );
					}
					wp_reset_postdata();
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 */
	public function update( $new_instance, $old_instance ): array {
		return array( 'title' => sanitize_text_field( $new_instance['title'] ?? '' ) );
	}

	/**
	 * @param array $instance Widget settings.
	 */
	public function form( $instance ): void {
		printf(
			'<p><label for="%1$s">%2$s</label> <input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s" placeholder="%5$s"></p>',
			esc_attr( $this->get_field_id( 'title' ) ),
			esc_html__( 'Title:', 'fmovie' ),
			esc_attr( $this->get_field_name( 'title' ) ),
			esc_attr( (string) ( $instance['title'] ?? '' ) ),
			esc_attr__( 'Top 10', 'fmovie' )
		);
	}
}

/**
 * "Most Commented" box: the titles with the most comments. It is useful once
 * the WordPress comments are open, and shows only titles that have a poster.
 */
class FMovie_Commented_Widget extends WP_Widget {

	/** Titles shown. */
	private const NUMBER = 10;

	public function __construct() {
		parent::__construct(
			'most_commented_widget',
			__( 'Most Commented', 'fmovie' ),
			array(
				'classname'   => 'most_commented_widget',
				'description' => __( 'The titles with the most comments.', 'fmovie' ),
			)
		);
	}

	/**
	 * IDs of the most commented titles, cached for ten minutes.
	 *
	 * @return int[]
	 */
	private function titles(): array {
		$ids = get_transient( 'fmovie_most_commented' );
		if ( is_array( $ids ) ) {
			return $ids;
		}

		$ids = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'fields'              => 'ids',
				'posts_per_page'      => self::NUMBER,
				'orderby'             => 'comment_count',
				'order'               => 'DESC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);

		// Only titles that actually have a comment.
		$ids = array_values(
			array_filter(
				array_map( 'intval', $ids ),
				static fn( int $id ): bool => (int) get_comments_number( $id ) > 0
			)
		);

		set_transient( 'fmovie_most_commented', $ids, 10 * MINUTE_IN_SECONDS );

		return $ids;
	}

	/**
	 * @param array $args     Sidebar markup.
	 * @param array $instance Widget settings.
	 */
	public function widget( $args, $instance ): void {
		global $post;

		$ids = $this->titles();
		if ( ! $ids ) {
			return;
		}

		$title = trim( (string) ( $instance['title'] ?? '' ) );

		echo $args['before_widget'] . $args['before_title'] . esc_html( '' !== $title ? $title : __( 'Most Commented', 'fmovie' ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="body">' . "\n" . '<div class="scaff top9 items">' . "\n";

		foreach ( $ids as $number => $post_id ) {
			$post = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );
			get_template_part( 'template-parts/content/content', 'mini', array( 'number' => $number + 1 ) );
		}
		wp_reset_postdata();

		echo "</div>\n</div>\n" . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 */
	public function update( $new_instance, $old_instance ): array {
		return array( 'title' => sanitize_text_field( $new_instance['title'] ?? '' ) );
	}

	/**
	 * @param array $instance Widget settings.
	 */
	public function form( $instance ): void {
		printf(
			'<p><label for="%1$s">%2$s</label> <input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s" placeholder="%5$s"></p>',
			esc_attr( $this->get_field_id( 'title' ) ),
			esc_html__( 'Title:', 'fmovie' ),
			esc_attr( $this->get_field_name( 'title' ) ),
			esc_attr( $instance['title'] ?? '' ),
			esc_attr__( 'Most Commented', 'fmovie' )
		);
	}
}
