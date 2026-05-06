<?php

namespace Drupal\fellowship_testimonials\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Database\Connection;
use Drupal\Core\Messenger\MessengerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class FellowshipTestimonialsAddForm extends FormBase {

  protected $database;
  protected $messenger;

  public function __construct(Connection $database, MessengerInterface $messenger) {
    $this->database = $database;
    $this->messenger = $messenger;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('messenger')
    );
  }

  public function getFormId() {
    return 'fellowship_testimonials_add_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, $no_js_use = FALSE, $testimonial_id = 0) {
    // Load existing testimonial if $testimonial_id is provided.
    $testimonial = [];
    if ($testimonial_id) {
      $testimonial = $this->database->query(
        "SELECT * FROM {fellowship_testimonials} WHERE id = :id",
        [':id' => $testimonial_id]
      )->fetchAssoc();
    }

    $form['activity'] = [
      '#type' => 'select',
      '#title' => $this->t('Select Activity'),
      '#options' => [
        'Semester Long Internship' => $this->t('Semester Long Internship'),
        'FOSSEE Summer Fellowship' => $this->t('FOSSEE Summer Fellowship'),
      ],
      '#required' => TRUE,
      '#default_value' => $testimonial['activity'] ?? NULL,
    ];

    $form['fellowship_year'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Enter the year of participation'),
      '#attributes' => ['placeholder' => $this->t('For eg: 2019')],
      '#required' => TRUE,
      '#default_value' => $testimonial['year'] ?? NULL,
    ];

    $form['fellowship_task'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Enter FLOSS category'),
      '#attributes' => ['placeholder' => $this->t('For eg: Python, DWSIM, eSim etc')],
      '#required' => TRUE,
      '#default_value' => $testimonial['fellowship_task'] ?? NULL,
    ];

    $form['opt_text_or_video'] = [
      '#type' => 'select',
      '#title' => $this->t('Select type of experience'),
      '#options' => [
        'T' => $this->t('Text'),
        'V' => $this->t('Video'),
      ],
      '#required' => TRUE,
      '#ajax' => [
        'callback' => '::ajaxTestimonialType',
        'wrapper' => 'testimonial-type-wrapper',
      ],
      '#default_value' => $testimonial['testimonial_type'] ?? NULL,
    ];

    $form['testimonial_text'] = [
      '#type' => 'text_format',
      '#format' => 'full_html',
      '#title' => $this->t('Experience in text format'),
      '#prefix' => '<div id="testimonial-text">',
      '#suffix' => '</div>',
      '#states' => [
        'visible' => [
          ':input[name="opt_text_or_video"]' => ['value' => 'T'],
        ],
      ],
      '#default_value' => $testimonial['testimonial_text'] ?? NULL,
    ];

    $form['testimonial_video'] = [
      '#type' => 'textfield',
      '#title' => $this->t('URL to experience video'),
      '#attributes' => ['placeholder' => $this->t('Copy paste the static URL of the video, for eg: https://static.fossee.in/fossee/videos/FOSSEE_intern_Video/DSC_0006.m4v')],
      '#prefix' => '<div id="testimonial-video">',
      '#suffix' => '</div>',
      '#states' => [
        'visible' => [
          ':input[name="opt_text_or_video"]' => ['value' => 'V'],
        ],
      ],
      '#default_value' => $testimonial['testimonial_video'] ?? NULL,
    ];

    // Fellows fieldset.
    $form['fellows_fieldset'] = [
      '#type' => 'fieldset',
      '#tree' => TRUE,
      '#prefix' => '<div id="fellows-fieldset-wrapper">',
      '#suffix' => '</div>',
    ];

    $num_fellows = $form_state->get('num_fellows') ?: 1;
    $form_state->set('num_fellows', $num_fellows);

    for ($i = 0; $i < $num_fellows; $i++) {
      $form['fellows_fieldset'][$i]['s_text'] = [
        '#type' => 'item',
        '#markup' => '<h4><label>' . $this->t('Participant : @num', ['@num' => $i + 1]) . '</label></h4>',
      ];
      $form['fellows_fieldset'][$i]['fellowname'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Name'),
        '#default_value' => $testimonial['fellows'][$i]['name'] ?? '',
      ];
      $form['fellows_fieldset'][$i]['institute'] = [
        '#type' => 'textfield',
        '#title' => $this->t('University'),
        '#default_value' => $testimonial['fellows'][$i]['institute'] ?? '',
      ];
      $form['fellows_fieldset'][$i]['place'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Place'),
        '#default_value' => $testimonial['fellows'][$i]['place'] ?? '',
      ];
    }

    $form['fellows_count'] = [
      '#type' => 'hidden',
      '#value' => $num_fellows - 1,
    ];

    $form['fellows_fieldset']['add_fellows'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add Participant'),
      '#limit_validation_errors' => [],
      '#submit' => ['::fellowsAddMoreAddOne'],
      '#ajax' => [
        'callback' => '::fellowsAddMoreCallback',
        'wrapper' => 'fellows-fieldset-wrapper',
      ],
    ];

    if ($num_fellows > 1) {
      $form['fellows_fieldset']['remove_fellows'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove'),
        '#limit_validation_errors' => [],
        '#submit' => ['::fellowsAddMoreRemoveOne'],
        '#ajax' => [
          'callback' => '::fellowsAddMoreCallback',
          'wrapper' => 'fellows-fieldset-wrapper',
        ],
      ];
    }

    if ($no_js_use && isset($form['fellows_fieldset']['remove_fellows']['#ajax'])) {
      unset($form['fellows_fieldset']['remove_fellows']['#ajax']);
      unset($form['fellows_fieldset']['add_fellows']['#ajax']);
    }

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  public function ajaxTestimonialType(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();
    $type = $form_state->getValue('opt_text_or_video');
    if ($type === 'V') {
      $response->addCommand(new ReplaceCommand('#testimonial-video', $form['testimonial_video']));
      $response->addCommand(new HtmlCommand('#testimonial-text', ''));
    } else {
      $response->addCommand(new ReplaceCommand('#testimonial-text', $form['testimonial_text']));
      $response->addCommand(new HtmlCommand('#testimonial-video', ''));
    }
    return $response;
  }

  public function fellowsAddMoreCallback(array &$form, FormStateInterface $form_state) {
    return $form['fellows_fieldset'];
  }

  public function fellowsAddMoreAddOne(array &$form, FormStateInterface $form_state) {
    $num_fellows = $form_state->get('num_fellows');
    $form_state->set('num_fellows', $num_fellows + 1);
    $form_state->setRebuild(TRUE);
  }

  public function fellowsAddMoreRemoveOne(array &$form, FormStateInterface $form_state) {
    $num_fellows = $form_state->get('num_fellows');
    if ($num_fellows > 1) {
      $form_state->set('num_fellows', $num_fellows - 1);
    }
    $form_state->setRebuild(TRUE);
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Add validation logic here.
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $testimonial_type = $values['opt_text_or_video'];

    if ($testimonial_type === 'V') {
      $query = $this->database->insert('fellowship_testimonials')
        ->fields([
          'activity' => $values['activity'],
          'year' => $values['fellowship_year'],
          'fellowship_task' => $values['fellowship_task'],
          'testimonial_video' => $values['testimonial_video'],
          'testimonial_type' => 'V',
        ]);
    } else {
      $query = $this->database->insert('fellowship_testimonials')
        ->fields([
          'activity' => $values['activity'],
          'year' => $values['fellowship_year'],
          'fellowship_task' => $values['fellowship_task'],
          'testimonial_text' => $values['testimonial_text']['value'],
          'testimonial_text_format' => $values['testimonial_text']['format'],
          'testimonial_type' => 'T',
        ]);
    }

    $result = $query->execute();

    // Insert fellows.
    $fellows_upload = 0;
    foreach ($values['fellows_fieldset'] as $delta => $fellow) {
  // Skip if $fellow is not an array or if 'fellowname' is empty.
  if (!is_array($fellow) || empty($fellow['fellowname'])) {
    continue;
  }

  $this->database->insert('fellows')
    ->fields([
      't_id' => $result,
      'name' => trim($fellow['fellowname']),
      'institute' => trim($fellow['institute']),
      'place' => trim($fellow['place']),
    ])
    ->execute();

  $fellows_upload++;
}

    if (!$result) {
      $this->messenger->addError($this->t('Something went wrong, please try again.'));
    } else {
      $this->messenger->addStatus($this->t('Internship Experiences added successfully.'));
    }

    //$form_state->setRedirect('fellowship_testimonials.edit');
  }
}