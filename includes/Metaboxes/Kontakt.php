<?php

namespace FAU_Person\Metaboxes;

use FAU_Person\Data;
use FAU_Person\Config;

defined('ABSPATH') || exit;

/**
 * Define Metaboxes for Kontakt-Edit
 */
class Kontakt extends Metaboxes
{

    protected $pluginFile;
    private $settings = '';

    public function __construct($pluginFile, $settings)  {
        $this->pluginFile = $pluginFile;
        $this->settings = $settings;
    }

    public function onLoaded() {
        add_filter('cmb2_meta_boxes', array($this, 'cmb2_kontakt_metaboxes'));
    }



    public function cmb2_kontakt_metaboxes($meta_boxes)  {
        $prefix = $this->prefix;

        $contactselect_connection = Data::get_contactdata(1);
        $default_fau_person_typ = Data::get_default_fau_person_typ();

        $person_id = 0;

        if (isset($_GET['post'])) {
            $person_id = intval($_GET['post']);
        } elseif (isset($_POST['post_ID'])) {
            $person_id = intval($_POST['post_ID']);
        }

        $univis_id = get_post_meta($person_id, 'fau_person_univis_id', true);
        $univisdata = Data::get_fields($person_id, $univis_id, 0, false, true);
        $univis_default = Data::univis_defaults($person_id);

        $defaultkurzauszug = '';
        if (get_post_field('post_excerpt', $person_id)) {
            $defaultkurzauszug  = get_post_field('post_excerpt', $person_id);
        }
        // Meta-Box Weitere Informationen - fau_person_adds
        $meta_boxes['fau_person_textinfos'] = array(
            'id' => 'fau_person_textinfos',
            'title' => __('Short Contact description', 'fau-person'),
            'object_types' => array('person'), // post type
            'context' => 'normal',
            'priority' => 'high',
            'fields' => array(
                array(
                    'name' => __('Short description', 'fau-person'),
                    'desc' => __('Short description of the contact when using the attribute <code>show="description"</code>.', 'fau-person'),
                    'type' => 'textarea_small',
                    'id' => $prefix . 'description',
                    'default'    => $defaultkurzauszug
                ),

                array(
                    'name' => __('Short description (sidebar and compact contact lists)', 'fau-person'),
                    'desc' => __('This short description is used with the attribute <code>show="description"</code> within a sidebar (<code>format="sidebar"</code>) or a list (<code>format="kompakt"</code>).', 'fau-person'),
                    'type' => 'textarea_small',
                    'id' => $prefix . 'small_description',
                    'default'    => $defaultkurzauszug
                ),

            )
        );



        // Meta-Box Kontaktinformation - fau_person_info
        $meta_boxes['fau_person_info'] = array(
            'id' => 'fau_person_info',
            'title' => __('Contact information', 'fau-person'),
            'object_types' => array('person'), // post type
            //'show_on_cb' => array( 'key' => 'submenu-slug', 'value' => 'kontakt' ),        
            'context' => 'normal',
            'priority' => 'default',
            'fields' => array(
                array(
                    'name' => __('Honorific prefix', 'fau-person'),
                    'desc' => '',
                    'type' => 'select',
                    'options' => array(
                        '' => __('Not specified', 'fau-person'),
                        'Dr.' => __('Doctor', 'fau-person'),
                        'Prof.' => __('Professor', 'fau-person'),
                        'Prof. Dr.' => __('Professor Doctor', 'fau-person'),
                        'Prof. em.' => __('Professor (Emeritus)', 'fau-person'),
                        'Prof. Dr. em.' => __('Professor Doctor (Emeritus)', 'fau-person'),
                        'PD' => __('Privatdozent', 'fau-person'),
                        'PD Dr.' => __('Privatdozent Doctor', 'fau-person')
                    ),
                    'id' => $prefix . 'honorificPrefix',
                    'after' => $univis_default['honorificPrefix'],
                    'show_on_cb' => 'callback_cmb2_show_on_person'
                ),
                array(
                    'name' => __('Given name', 'fau-person'),
                    'desc' => '',
                    'type' => 'text',
                    'id' => $prefix . 'givenName',
                    'after' => $univis_default['givenName'],
                    'show_on_cb' => 'callback_cmb2_show_on_person',
                    'attributes'  => array(
                        'placeholder' => $univisdata['givenName'],
                    ),
                ),
                array(
                    'name' => __('Family name', 'fau-person'),
                    'desc' => '',
                    'type' => 'text',
                    'id' => $prefix . 'familyName',
                    'after' => $univis_default['familyName'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['familyName'],
                    ),
                    'show_on_cb' => 'callback_cmb2_show_on_person'
                ),

                array(
                    'name' => __('Honorific suffix', 'fau-person'),
                    'desc' => '',
                    'type' => 'text',
                    'id' => $prefix . 'honorificSuffix',
                    'after' => $univis_default['honorificSuffix'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['honorificSuffix'],
                    ),
                    'show_on_cb' => 'callback_cmb2_show_on_person'
                ),
                array(
                    'name' => __('Job title/function', 'fau-person'),
                    'desc' => '',
                    'id' => $prefix . 'jobTitle',
                    'type' => 'text',
                    'after' => $univis_default['jobTitle'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['jobTitle'],
                    ),
                ),
                array(
                    'name' => __('Organization', 'fau-person'),
                    'desc' => __('Enter the organization (chair or institution).', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'worksFor',
                    'after' => $univis_default['worksFor'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['worksFor'],
                    ),
                ),
                array(
                    'name' => __('Working group', 'fau-person'),
                    'desc' => __('Enter the department or working group.', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'department',
                    'after' => $univis_default['department'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['department'],
                    ),

                ),


                array(
                    'name' => __('Room', 'fau-person'),
                    'desc' => '',
                    'type' => 'text',
                    'id' => $prefix . 'workLocation',
                    'after' => $univis_default['workLocation'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['workLocation'],
                    ),
                ),
                array(
                    'name' => __('Location of telephone and fax connection', 'fau-person'),
                    'desc' => '',
                    'type' => 'radio',
                    'id' => $prefix . 'telephone_select',
                    'options' => array(
                        'erl' => __('University-internal (Erlangen)', 'fau-person'),
                        'nbg' => __('University-internal (Nuremberg)', 'fau-person'),
                        'standard' => __('General telephone number', 'fau-person')
                    ),
                    'default' => 'standard'
                ),
                array(
                    'name' => __('Phone', 'fau-person'),
                    'desc' => __('For university-internal numbers use the international format +49 9131 85-22222 for Erlangen and +49 911 5302-555 for Nuremberg.', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'telephone',
                    'sanitization_cb' => 'validate_number',
                    'after' => $univis_default['telephone'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['telephone'],
                    ),
                ),
                array(
                    'name' => __('Fax', 'fau-person'),
                    'desc' => __('For university-internal numbers use the international format +49 9131 85-22222 for Erlangen and +49 911 5302-555 for Nuremberg, for numbers outside the university use the international format +49 9131 1111111.', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'faxNumber',
                    'sanitization_cb' => 'validate_number',
                    'after' => $univis_default['faxNumber'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['faxNumber'],
                    ),
                ),
                array(
                    'name' => __('Mobile phone', 'fau-person'),
                    'desc' => __('Please use the international format +49 176 1111111.', 'fau-person'),
                    'type' => 'text',
                    'sanitization_cb' => 'validate_number',
                    'id' => $prefix . 'mobilePhone',
                    'after' => $univis_default['mobilePhone'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['mobilePhone'],
                    ),
                ),
                array(
                    'name' => __('Email', 'fau-person'),
                    'desc' => '',
                    'type' => 'text_email',
                    'id' => $prefix . 'email',
                    'after' => $univis_default['email'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['email'],
                    ),
                ),
                array(
                    'name' => __('Web page', 'fau-person'),
                    'desc' => '',
                    'type' => 'text_url',
                    'id' => $prefix . 'url',
                    'after' => $univis_default['url'],
                    'attributes'  => array(
                        'placeholder' => $univisdata['url'],
                    ),
                ),
                array(
                    'name' => __('Sort field', 'fau-person'),
                    'desc' => __('Use this for sorting that is not based on name, contact page title, or first name. Enter the letters or numbers you want to sort by here. To sort the entries, include the attribute <code>sort=“sorting_field”</code> in the shortcode.', 'fau-person'),
                    'type' => 'text_small',
                    'id' => $prefix . 'alternateName',
                    'attributes'  => array(
                        'placeholder' => $univisdata['alternateName'],
                    ),
                    'show_on_cb' => 'callback_cmb2_show_on_einrichtung'
                ),
                array(
                    'name' => __('Name and "more"-link link to page ...', 'fau-person'),
                    'desc' => __('Optional URL for a self defined webpage of the contact. If this field stays empty, the contact link will be set to the contact page.', 'fau-person'),
                    'type' => 'text_url',
                    'id' => $prefix . 'link',
                    'attributes'  => array(
                        'placeholder' => get_permalink($person_id),
                    ),
                    //'after' => '<hr>' . __('Zum Anzeigen der Person verwenden Sie bitte die ID', 'fau-person') . ' ' . $helpuse,                
                ),
            )
        );

        $meta_boxes['fau_person_adressdaten'] = array(
            'id' => 'fau_person_adressdaten',
            'title' => __('Postal address data', 'fau-person'),
            'object_types' => array('person'), // post type
            'context' => 'normal',
            'priority' => 'default',
            'fields' => array(
                array(
                    'name' => __('Street address', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'streetAddress',
                    'attributes'  => array(
                        'placeholder' => $univisdata['streetAddress'],
                    ),

                ),
                array(
                    'name' => __('Postal code', 'fau-person'),
                    //'desc' => 'Wenn der Ort aus UnivIS übernommen werden soll bitte leer lassen!',
                    'type' => 'text_small',
                    'id' => $prefix . 'postalCode',
                    'sanitization_cb' => 'validate_plz',
                    'attributes'  => array(
                        'placeholder' => $univisdata['postalCode'],
                    ),
                ),
                array(
                    'name' => __('City', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'addressLocality',
                    'attributes'  => array(
                        'placeholder' => $univisdata['addressLocality'],
                    ),
                ),
                array(
                    'name' => __('Country', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'addressCountry',
                    'attributes'  => array(
                        'placeholder' => $univisdata['addressCountry'],
                    ),
                ),

            )
        );


        /*  "instagram"=> [
		'title'  => 'Instagram',
		'class' => 'instagram'
	    ],
	*/

        $somes = Config::getSocialMediaList();
        $somefields = array();



        foreach ($somes as $key => $value) {
            $name = $somes[$key]['title'];
            $desc = '';
            if (isset($somes[$key]['desc'])) {
                $desc = $somes[$key]['desc'];
            }
            $thissome['name'] = $name . ' URL';
            $thissome['desc'] = $desc;
            $thissome['type'] = 'text_url';
            $thissome['id'] =  $prefix . $key . '_url';
            $thissome['protocols'] = array('https');

            array_push($somefields, $thissome);
        }



        // Meta-Box Social Media - fau_person_social_media
        $meta_boxes['fau_person_social_media'] = array(
            'id' => 'fau_person_social_media',
            'title' => __('Social media', 'fau-person'),
            'object_types' => array('person'), // post type
            'context' => 'normal',
            'priority' => 'default',
            'fields' => $somefields,

        );

        // Meta-Box Weitere Informationen - fau_person_adds
        $meta_boxes['fau_person_adds'] = array(
            'id' => 'fau_person_adds',
            'title' => __('Office hours', 'fau-person'),
            'object_types' => array('person'), // post type
            'context' => 'normal',
            'priority' => 'default',
            'fields' => array(

                array(
                    'name' => __('Office hours: headline', 'fau-person'),
                    'desc' => __('Output in bold letters before office hours.', 'fau-person'),
                    'type' => 'text',
                    'id' => $prefix . 'hoursAvailable_text'
                ),
                array(
                    'name' => __('Office hours: general remarks or comments', 'fau-person'),
                    'desc' => __('You can use HTML for formatting (e.g. &lt;br&gt; for line break). Output before office hours.', 'fau-person'),
                    'type' => 'textarea_small',
                    'id' => $prefix . 'hoursAvailable'
                ),
                array(
                    'id' => $prefix . 'hoursAvailable_group',
                    'type' => 'group',
                    'desc' => $univis_default['hoursAvailable_group'],
                    //'desc' => __('Bitte geben Sie die Sprechzeiten an.', 'fau-person'),
                    'options' => array(
                        'group_title' => __('Office hours {#}', 'fau-person'),
                        'add_button' => __('Add another office hour', 'fau-person'),
                        'remove_button' => __('Delete office hour', 'fau-person'),
                        //'sortable' => true,
                    ),
                    'fields' => array(
                        array(
                            'name' =>  __('Repetition', 'fau-person'),
                            'id' => 'repeat',
                            'type' => 'radio_inline',
                            'options' => array(
                                '-' => __('None', 'fau-person'),
                                'd1' => __('daily', 'fau-person'),
                                'w1' => __('weekly', 'fau-person'),
                                'w2' => __('every 2 weeks', 'fau-person'),
                            )
                        ),
                        array(
                            'name' =>  __('date', 'fau-person'),
                            'id' => 'repeat_submode',
                            'type' => 'multicheck',
                            'options' => array(
                                '1' => __('Monday', 'fau-person'),
                                '2' => __('Tuesday', 'fau-person'),
                                '3' => __('Wednesday', 'fau-person'),
                                '4' => __('Thursday', 'fau-person'),
                                '5' => __('Friday', 'fau-person'),
                                '6' => __('Saturday', 'fau-person'),
                                '7' => __('Sunday', 'fau-person'),
                            )
                        ),
                        array(
                            'name' =>  __('from', 'fau-person'),
                            'id' => 'starttime',
                            'type' => 'text_time',
                            'time_format' => 'H:i',
                        ),
                        array(
                            'name' =>  __('to', 'fau-person'),
                            'id' => 'endtime',
                            'type' => 'text_time',
                            'time_format' => 'H:i',
                        ),
                        array(
                            'name' =>  __('Room', 'fau-person'),
                            'id' => 'office',
                            'type' => 'text_small',
                        ),
                        array(
                            'name' =>  __('Comment', 'fau-person'),
                            'id' => 'comment',
                            'type' => 'text',
                        ),
                    ),

                ),

            )
        );


        // Meta-Box Synchronisierung mit externen Daten - fau_person_sync ab hier
        $meta_boxes['fau_person_sync'] = array(
            'id' => 'fau_person_sync',
            'title' => __('Meta data for contact', 'fau-person'),
            'object_types' => array('person'), // post type
            'context' => 'side',
            'priority' => 'high',
            'fields' => array(
                array(
                    'name' => __('Type of contact', 'fau-person'),
                    'type' => 'select',
                    'options' => array(
                        'realperson' => __('Person (general)', 'fau-person'),
                        'realmale' => __('Person (male)', 'fau-person'),
                        'realfemale' => __('Person (female)', 'fau-person'),
                        'einrichtung' => __('Institution', 'fau-person'),
                        'pseudo' => __('Alias', 'fau-person'),
                    ),
                    'id' => $prefix . 'typ',
                    'default' => $default_fau_person_typ
                ),

            )
        );



        // Meta-Box um eine Kontaktperson oder -Einrichtung zuzuordnen
        $meta_boxes['fau_person_connection'] = array(
            'id' => 'fau_person_connection',
            'title' => __('Contact person / related contacts', 'fau-person'),
            'object_types' => array('person'), // post type
            'context' => 'normal',
            'priority' => 'default',
            'fields' => array(
                array(
                    'name' => __('Type of relationship', 'fau-person'),
                    'desc' => __('This text will be shown in front of the related contacts (e.g. Secretary, Contact via).', 'fau-person'),
                    'id' => $prefix . 'connection_text',
                    'type' => 'text',
                ),
                array(
                    'name' => __('Choose related contacts', 'fau-person'),
                    'desc' => '',
                    'id' => $prefix . 'connection_id',
                    'type' => 'select',
                    'options' => $contactselect_connection,
                    'repeatable' => true,
                ),
                array(
                    'name' => __('Shown data of related contacts', 'fau-person'),
                    'desc' => '',
                    'id' => $prefix . 'connection_options',
                    'type' => 'multicheck',
                    'options' => array(
                        'contactPoint' => __('Address', 'fau-person'),
                        'telephone' => __('Phone', 'fau-person'),
                        'faxNumber' => __('Fax', 'fau-person'),
                        'email' => __('Email', 'fau-person'),
                        'hoursAvailable' => __('Office hours', 'fau-person'),
                    )
                ),
                array(
                    'name' => __('Hide own data', 'fau-person'),
                    'desc' => __('Only informations of related contacts will be shown in output.', 'fau-person'),
                    'type' => 'checkbox',
                    'id' => $prefix . 'connection_only',
                    //'before' => $standort_sync,
                ),
            )
        );





        return $meta_boxes;
    }

    //Anzeigen des Feldes nur bei Personen
    function callback_cmb2_show_on_person($field)
    {
        $default_fau_person_typ = Data::get_default_fau_person_typ();
        $typ = get_post_meta($field->object_id, 'fau_person_typ', true);
        if ($typ == 'pseudo' || $typ == 'einrichtung' || $default_fau_person_typ == 'einrichtung') {
            $person = false;
        } else {
            $person = true;
        }
        return $person;
    }

    //Anzeigen des Feldes nur bei Einrichtungen
    function callback_cmb2_show_on_einrichtung($field)
    {
        $default_fau_person_typ = Data::get_default_fau_person_typ();
        $typ = get_post_meta($field->object_id, 'fau_person_typ', true);
        if ($typ == 'pseudo' || $typ == 'einrichtung' || $default_fau_person_typ == 'einrichtung') {
            $einrichtung = true;
        } else {
            $einrichtung = false;
        }
        return $einrichtung;
    }
}
