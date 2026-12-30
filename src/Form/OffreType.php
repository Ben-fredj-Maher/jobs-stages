<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Entreprise;
use App\Entity\Offre;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class OffreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => "Titre de l'offre",
                'constraints' => [
                    new NotBlank(['message' => 'Le titre est obligatoire.']),
                    new Length(['max' => 255]),
                ],
            ])

            ->add('description', TextareaType::class, [
                'label' => 'Description détaillée',
                'attr' => ['rows' => 6],
                'constraints' => [
                    new NotBlank(['message' => 'La description est obligatoire.']),
                ],
            ])

            ->add('type', ChoiceType::class, [
                'label' => "Type d'offre",
                'choices' => [
                    'Stage' => 'Stage',
                    'CDI' => 'CDI',
                    'CDD' => 'CDD',
                    'Alternance' => 'Alternance',
                ],
                'placeholder' => 'Choisir un type',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez choisir un type.']),
                ],
            ])

            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'constraints' => [
                    new NotBlank(['message' => 'La ville est obligatoire.']),
                    new Length(['max' => 255]),
                ],
            ])

            ->add('salaire', NumberType::class, [
                'label' => 'Salaire (DT)',
                'required' => false,
                'scale' => 2,
                'constraints' => [
                    new PositiveOrZero([
                        'message' => 'Le salaire doit être positif ou égal à zéro.',
                    ]),
                ],
            ])

            ->add('dateLimite', DateType::class, [
                'label' => 'Date limite de candidature',
                'widget' => 'single_text',
                'constraints' => [
                    new NotBlank(['message' => 'La date limite est obligatoire.']),
                ],
            ])

            ->add('active', CheckboxType::class, [
                'label' => 'Publier cette offre',
                'required' => false,
            ])

            ->add('entreprise', EntityType::class, [
                'class' => Entreprise::class,
                'choice_label' => 'nom',
                'label' => 'Entreprise',
                'placeholder' => 'Choisir une entreprise',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez choisir une entreprise.']),
                ],
            ])

            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'label' => 'Catégorie',
                'placeholder' => 'Choisir une catégorie',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez choisir une catégorie.']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Offre::class,
        ]);
    }
}
