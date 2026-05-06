<?php

namespace Drupal\fellowship_testimonials\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Database\Connection;

/**
 * Provides a 'TextTestimonialsBlock' block.
 *
 * @Block(
 *   id = "text_testimonials_block",
 *   admin_label = @Translation("Text Testimonials"),
 *   category = @Translation("Custom"),
 * )
 */
class TextTestimonialsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a new TextTestimonialsBlock.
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
    $query = $this->database->select('fellowship_testimonials', 'ft');
    $query->fields('ft');
    $query->condition('testimonial_type', 'T');
    $query->condition('display_status', '0');
    $query->orderBy('year', 'DESC');
    $result = $query->execute();

    $build = [];

    foreach ($result as $row) {
      $speakerquery = $this->database->select('fellows', 'f');
      $speakerquery->fields('f');
      $speakerquery->condition('t_id', $row->id);
      $speakerresult = $speakerquery->execute();
      //$speakerrow = $speakerresult->fetchObject();
$testimonial = [
  '#type' => 'container',
  '#attributes' => [
    'class' => ['testimonial-container'],
  ],
];

$testimonial['text'] = [
  '#type' => 'markup',
  '#markup' => "{$row->testimonial_text}",
];
$markup = '';
foreach ($speakerresult as $speakerrow) {
    $markup .= '<p style="margin: 0;">';
    $markup .= '<strong>' . $speakerrow->name . '</strong><br>';
    $markup .= $speakerrow->institute . ', ' . $speakerrow->place . '<br>';
    $markup .= $row->fellowship_task . ', ' . $row->activity . ', ' . $row->year;
    $markup .= '</p>';
}

// Use html_tag to wrap the markup with a div and apply styles
$testimonial['speaker'] = [
    '#type' => 'html_tag',
    '#tag' => 'div',
    '#attributes' => [
        'style' => 'text-align: right;',
    ],
    '#value' => $markup,
];

     

      $build[] = $testimonial;
    }

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    // Disable cache tags.
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    // Disable cache contexts.
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge() {
    // Disable caching.
    return 0;
  }
}