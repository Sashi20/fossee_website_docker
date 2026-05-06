<?php

/**
 * @file
 * Contains \Drupal\fellowship_testimonials\Form\FellowshipTestimonialsDisplayForm.
 */

namespace Drupal\fellowship_testimonials\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\Core\Render\RendererInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class FellowshipTestimonialsDisplayForm extends FormBase {

  /**
   * The pager manager.
   *
   * @var \Drupal\Core\Pager\PagerManagerInterface
   */
  protected $pagerManager;

  /**
   * The renderer service.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('pager.manager'),
      $container->get('renderer')
    );
  }

  /**
   * Constructs a new FellowshipTestimonialsDisplayForm.
   *
   * @param \Drupal\Core\Pager\PagerManagerInterface $pager_manager
   *   The pager manager.
   * @param \Drupal\Core\Render\RendererInterface $renderer
   *   The renderer service.
   */
  public function __construct(PagerManagerInterface $pager_manager, RendererInterface $renderer) {
    $this->pagerManager = $pager_manager;
    $this->renderer = $renderer;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'fellowship_testimonials_display_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = [];
 $form['tabs'] = [
      '#type' => 'horizontal_tabs',
      '#title' => $this->t('Testimonials'),
    ];

    // Tab 1
    
    $form['tab1'] = [
      '#type' => 'details',
      '#title' => $this->t('Text'),
      '#group' => 'tabs',
    ];
    $form['tab1']['testimonials_text'] = [
      '#type' => 'container',
      //'#title' => $this->t('Video Testimonials'),
      'content' => $this->getTextTestimonials(),
    ];

    $form['tab2'] = [
      '#type' => 'details',
      '#title' => $this->t('Video'),
      '#group' => 'tabs',
    ];
    $form['tab2']['testimonials_video'] = [
      '#type' => 'container',
      //'#title' => $this->t('Video Testimonials'),
      'content' => $this->getVideoTestimonials(),
    ];
    

    return $form;
  }

  /**
   * Builds the video testimonials.
   */
  protected function getVideoTestimonials() {
    $page = \Drupal::service('pager.parameters')->findPage();
  $limit = 4; // Number of items per page

  $query = \Drupal::database()->select('fellowship_testimonials', 'ft');
  $query->fields('ft');
  $query->condition('testimonial_type', 'V');
  $query->condition('hidden', '0');
  $query->orderBy('year', 'DESC');
  $query->extend('Drupal\Core\Database\Query\PagerSelectExtender')->limit($limit)->element(0);

  $result = $query->execute();

  $build = [];

  foreach ($result as $row) {
    $speakerquery = \Drupal::database()->select('fellows', 'f');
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
   * Builds the text testimonials.
   */
  protected function getTextTestimonials() {
    $query = \Drupal::database()->select('fellowship_testimonials', 'ft');
    $query->fields('ft');
    $query->condition('testimonial_type', 'T');
    $query->condition('hidden', '0');
    $query->orderBy('year', 'DESC');
    $result = $query->execute();

    $build = [];

    foreach ($result as $row) {
      $speakerquery = \Drupal::database()->select('fellows', 'f');
      $speakerquery->fields('f');
      $speakerquery->condition('t_id', $row->id);
      $speakerresult = $speakerquery->execute();
     // $speakerrow = $speakerresult->fetchObject();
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

  public function submitForm(array &$form, FormStateInterface $form_state) {
  }
}