<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use common\models\User;

/**
 * Form model para criar/editar utilizadores no backend + RBAC role.
 */
class UserForm extends Model
{
    public ?int $id = null;
    public string $email = '';
    public string $username = '';
    public int $status = 10;

    public ?string $password = null;   // virtual
    public ?string $role_name = null;  // RBAC role name (ex: 'comandante')

    private ?User $_user = null;

    public function rules(): array
    {
        return [
            [['email', 'username', 'status'], 'required'],
            ['email', 'email'],

            [['email', 'username'], 'string', 'max' => 255],
            [['status'], 'integer'],
            [['password'], 'string', 'min' => Yii::$app->params['user.passwordMinLength']],
            ['password', 'required', 'when' => fn() => $this->_user === null, 'enableClientValidation' => false],
            [['role_name'], 'string', 'max' => 64],

            // validações únicas (ignora o próprio no update)
            ['email', 'validateEmailUnique'],
            ['username', 'validateUsernameUnique'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'email' => 'Email',
            'username' => 'Username',
            'password' => 'Password',
            'status' => 'Estado',
            'role_name' => 'Role do Utilizador',
        ];
    }

    public function setUser(?User $user): void
    {
        $this->_user = $user;
        if ($user) {
            $this->id = (int)$user->id;
            $this->email = (string)$user->email;
            $this->username = (string)$user->username;
            $this->status = (int)$user->status;

            //Role atual (1 por user)
            $rolesByUser = Yii::$app->authManager->getRolesByUser($user->id);
            $current = reset($rolesByUser);
            $this->role_name = $current ? $current->name : null;
        }
    }

    public function getUser(): ?User
    {
        return $this->_user;
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $auth = Yii::$app->authManager;
        $role = $this->role_name ? $auth->getRole($this->role_name) : null;
        if ($this->role_name && !$role) {
            $this->addError('role_name', 'Perfil inválido.');
            return false;
        }

        $user = $this->_user ? clone $this->_user : new User();
        $user->email = $this->email;
        $user->username = $this->username;
        $user->status = $this->status;
        if ($user->isNewRecord) {
            $user->generateAuthKey();
        }
        if ($this->password !== null && $this->password !== '') {
            $user->setPassword($this->password);
        }

        $transaction = User::getDb()->beginTransaction();
        try {
            if (!$user->save()) {
                $transaction->rollBack();
                $this->addErrors($user->getErrors());
                return false;
            }
            $auth->revokeAll($user->id);
            if ($role !== null) {
                $auth->assign($role, $user->id);
            }
            $transaction->commit();
        } catch (\Throwable $error) {
            $transaction->rollBack();
            Yii::error($error, __METHOD__);
            $this->addError('role_name', 'Não foi possível guardar a conta e o perfil. Nenhuma alteração foi aplicada.');
            return false;
        }
        $this->_user = $user;
        $this->id = (int)$user->id;

        return true;
    }

    public function validateEmailUnique($attribute): void
    {
        $query = User::find()->andWhere(['email' => $this->email]);
        if ($this->id) {
            $query->andWhere(['<>', 'id', $this->id]);
        }
        if ($query->exists()) {
            $this->addError($attribute, 'Este email já está em uso.');
        }
    }

    public function validateUsernameUnique($attribute): void
    {
        $query = User::find()->andWhere(['username' => $this->username]);
        if ($this->id) {
            $query->andWhere(['<>', 'id', $this->id]);
        }
        if ($query->exists()) {
            $this->addError($attribute, 'Este username já está em uso.');
        }
    }
}