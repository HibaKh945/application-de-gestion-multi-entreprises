<?php

namespace App\Form;

use App\Entity\User;
use App\Entity\Company; 
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class UserEditAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'attr' => ['class' => 'form-control']
            ])
            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['class' => 'form-control']
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nom',
                'attr' => ['class' => 'form-control']
            ])
            ->add('plainPassword', PasswordType::class, [
                // instead of being set onto the object directly,
                // this is read and encoded in the controller
                'mapped' => false,
                'required' => $options['is_new'], // Requis seulement à la création
                'attr' => ['autocomplete' => 'new-password', 'class' => 'form-control'],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Veuillez entrer un mot de passe',
                    ]),
                    new Length([
                        'min' => 6,
                        'minMessage' => 'Votre mot de passe doit contenir au moins {{ limit }} caractères',

                        'max' => 4096,
                    ]),
                ],
                'label' => 'Mot de passe (laisser vide pour ne pas changer)'
            ])
            ->add('roles', ChoiceType::class, [
                'choices' => [
                    'Utilisateur' => 'ROLE_USER',
                    'Manager' => 'ROLE_MANAGER',
                    'Administrateur' => 'ROLE_ADMIN',
                    
                ],
                'multiple' => true, // Permet de sélectionner plusieurs rôles
                'expanded' => true,  // Affiche des checkboxes au lieu d'un select
                'label' => 'Rôles',
                'attr' => ['class' => 'form-check-inline']
            ])
            ->add('company', EntityType::class, [
                'class' => Company::class,
                'choice_label' => 'name', // Affiche le nom de l'entreprise dans le select
                'placeholder' => 'Aucune entreprise (pour les admins globaux)', // Optionnel
                'required' => false, // Une entreprise n'est pas toujours obligatoire (ex: pour un admin global)
                'label' => 'Entreprise associée',
                'attr' => ['class' => 'form-control']
            ])
        ;

        // Si ce n'est pas une nouvelle création, le mot de passe n'est pas requis
        if (!$options['is_new']) {
            $builder->get('plainPassword')->setRequired(false);
            $builder->get('plainPassword')->addModelTransformer(new \Symfony\Component\Form\CallbackTransformer(
                function ($toFront) { return ''; }, // Transforme la valeur du mot de passe en chaîne vide pour l'affichage
                function ($fromFront) { return $fromFront; } // Ne fait rien si le champ est vide
            ));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'is_new' => false, // Option pour différencier création et édition
        ]);
    }
}
