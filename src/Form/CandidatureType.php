<?php

namespace App\Form;

use App\Entity\Candidature;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class CandidatureType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('cvFile', FileType::class, [
                'label' => 'Votre CV (format PDF)',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez sélectionner votre CV.',
                    ]),
                    new File([
                        'maxSize' => '2M',
                        'mimeTypes' => [
                            'application/pdf',
                        ],
                        'mimeTypesMessage' => 'Veuillez envoyer un fichier PDF valide.',
                        'maxSizeMessage' => 'Votre CV ne doit pas dépasser 2 Mo.',
                    ]),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'accept' => '.pdf,application/pdf',
                ],
            ])
            ->add('lettreMotivation', TextareaType::class, [
                'label' => 'Lettre de motivation',
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'La lettre de motivation est obligatoire.',
                    ]),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 7,
                    'placeholder' => 'Expliquez pourquoi cette offre vous intéresse...',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Candidature::class,
        ]);
    }
}
