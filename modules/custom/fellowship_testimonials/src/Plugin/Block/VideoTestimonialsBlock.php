<?php

namespace Drupal\fellowship_testimonials\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Drupal\file\Entity\File;

/**
 * Provides a 'VideoTestimonialsBlock' block.
 *
 * @Block(
 *   id = "video_testimonials_block",
 *   admin_label = @Translation("Video Testimonials"),
 *   category = @Translation("Custom"),
 * )
 */
class VideoTestimonialsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a new VideoTestimonialsBlock.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, Connection $database) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('database')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
  // Initialize the pager
  $page = \Drupal::service('pager.parameters')->findPage();
  $limit = 4; // Number of items per page

  $query = $this->database->select('fellowship_testimonials', 'ft');
  $query->fields('ft');
  $query->condition('testimonial_type', 'V');
  $query->condition('display_status', '0');
  $query->orderBy('year', 'DESC');
  $query->extend('Drupal\Core\Database\Query\PagerSelectExtender')->limit($limit)->element(0);

  $result = $query->execute();

  $build = [];

  foreach ($result as $row) {
    $speakerquery = $this->database->select('fellows', 'f');
    $speakerquery->fields('f');
    $speakerquery->condition('t_id', $row->id);
    $speakerresult = $speakerquery->execute();

    // Container for the entire testimonial row
    $testimonial = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['row'],
        'style' => 'display: flex; align-items: center; gap: 20px; margin-bottom: 20px;',
      ],
    ];

    // Video element
    $testimonial['video'] = [
      '#type' => 'html_tag',
      '#tag' => 'video',
      '#attributes' => [
        'controls' => TRUE,
        'width' => '500',
        'height' => '400',
        'preload' => 'auto',
        'playsinline' => TRUE,
      ],
    ];

    // Add the <source> tag as a child of the <video> tag
    $testimonial['video']['source'] = [
      '#type' => 'html_tag',
      '#tag' => 'source',
      '#attributes' => [
        'src' => $row->testimonial_video,
        'type' => 'video/mp4',
      ],
    ];

    // Right side: Speaker info and details
    $testimonial['info'] = [
      '#type' => 'container',
      '#attributes' => [
        'style' => 'flex: 1;',
        'class' => ['col-9']
      ],
    ];
 $markup = ''; // Initialize an empty string

foreach ($speakerresult as $speakerrow) {
    // Concatenate each speaker's info to $markup
    $markup .= '<p><strong>' . $speakerrow->name . '</strong><br>';
    $markup .= 'Institute: ' . $speakerrow->institute . ', ' . $speakerrow->place . '</p>';
}

// Assign the final $markup to the render array
$testimonial['info']['speaker'] = [
    '#type' => 'markup',
    '#markup' => $markup,
];

    $testimonial['info']['details'] = [
      '#type' => 'markup',
      '#markup' => "<p><strong>Activity:</strong> {$row->activity}<br>
          <strong>Floss:</strong> {$row->fellowship_task}<br>
          <strong>Year of participation:</strong> {$row->year}</p>",
    ];

    $build[] = $testimonial;
  }

  // Add the pager to the build array
  $build['pager'] = [
    '#type' => 'pager',
  ];

  return $build;
}

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    // Return an empty array to disable cache tags.
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    // Return an empty array to disable cache contexts.
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge() {
    // Return 0 to disable caching.
    return 0;
  }
}